<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Illuminate\Support\Facades\Log;

class DataCleanerController extends Controller
{
    private string $pythonExecutablePath;
    private string $pythonScriptPath;

    public function __construct()
    {
        $this->pythonExecutablePath = env('PYTHON', 'python');
        $this->pythonScriptPath     = storage_path('app/python_scripts/main_script.py');
    }

    /**
     * Main UI
     */
    public function index()
    {
        return view('data-cleaner', [
            // Blade expects raw JSON blobs (it prints with {!! ... !!})
            'guideData'        => json_encode($this->getHierarchyData(), JSON_UNESCAPED_UNICODE),
            'brandSuggestions' => json_encode($this->getBrandSuggestions(), JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * Build Department -> Category -> [Subcategories[]] from ProductHierarchy
     */
    private function getHierarchyData(): array
    {
        $hierarchy = [];
        try {
            $items = DB::connection('sqlsrv')
                ->table('ProductHierarchy')
                ->select('ID','Name','Level','ParentID')
                ->orderBy('Level', 'asc')
                ->orderBy('ID', 'asc')
                ->get();

            if ($items->isEmpty()) {
                Log::warning('ProductHierarchy returned no rows.');
                return [];
            }

            $byId = [];
            foreach ($items as $row) {
                $byId[$row->ID] = $row;
            }

            foreach ($items as $row) {
                if ((int)$row->Level === 0) {
                    $hierarchy[$row->Name] = [];
                }
            }
            foreach ($items as $row) {
                if ((int)$row->Level === 1) {
                    $dept = $byId[$row->ParentID] ?? null;
                    if ($dept && isset($hierarchy[$dept->Name])) {
                        $hierarchy[$dept->Name][$row->Name] = [];
                    }
                }
            }
            foreach ($items as $row) {
                if ((int)$row->Level === 2) {
                    $cat  = $byId[$row->ParentID] ?? null;
                    $dept = $cat ? ($byId[$cat->ParentID] ?? null) : null;
                    if ($dept && isset($hierarchy[$dept->Name][$cat->Name])) {
                        $hierarchy[$dept->Name][$cat->Name][] = $row->Name;
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error("Failed building hierarchy: ".$e->getMessage());
        }
        return $hierarchy;
    }

    private function getBrandSuggestions(): array
    {
        try {
            return DB::connection('sqlsrv')->table('Brand')
                ->whereNotNull('BrandName')
                ->where('BrandName','!=','')
                ->distinct()
                ->orderBy('BrandName','asc')
                ->pluck('BrandName')
                ->toArray();
        } catch (\Exception $e) {
            Log::error("Brand suggestions error: ".$e->getMessage());
            return [];
        }
    }

    /**
     * Interactive: get next unprocessed item (Python selects)
     */
    public function getNextItem()
    {
        return $this->runPythonScript('process_single');
    }

    /**
     * Automatic batch
     */
    public function runAutomatic(Request $request)
    {
        $batch = max(1, (int) $request->input('batch_size', 10));
        return $this->runPythonScript('process_batch', ['--batch_size' => $batch]);
    }

    /**
     * Approve/correct & log training event
     */
    public function processItem(Request $request)
    {
        $itemCode            = (string)$request->input('itemCode', '');
        $originalDescription = (string)$request->input('originalDescription', '');
        $correctedData       = $request->input('correctedData') ?? [];
        $initialAiResponse   = $request->input('initialAiResponse') ?? [];
        $isApproved          = (bool)$request->input('isApproved');

        if ($itemCode === '') {
            return response()->json(['error' => 'Missing itemCode'], 422);
        }

        $this->saveToCleanedTable(
            $itemCode,
            $originalDescription,
            $correctedData,
            $isApproved ? 'USER_APPROVED' : 'USER_CORRECTED'
        );

        // always log to TrainingData (fine-tuning trail)
        $status = $isApproved ? 'APPROVED' : 'CORRECTED';
        $this->runPythonScript('save_training_event', [
            '--item_code'     => $itemCode,
            '--original_desc' => $originalDescription,
            '--initial_json'  => json_encode($initialAiResponse, JSON_UNESCAPED_UNICODE),
            '--user_json'     => json_encode($correctedData, JSON_UNESCAPED_UNICODE),
            '--status'        => $status,
        ]);

        return response()->json(['status' => 'success']);
    }

    /**
     * Skip current (ignored for now but recorded as SKIPPED)
     */
    public function skipItem(Request $request)
    {
        $itemCode            = (string)$request->input('itemCode', '');
        $originalDescription = (string)$request->input('originalDescription', '');

        if ($itemCode === '') {
            return response()->json(['error' => 'Missing itemCode'], 422);
        }

        $this->runPythonScript('save_training_event', [
            '--item_code'     => $itemCode,
            '--original_desc' => $originalDescription,
            '--initial_json'  => json_encode((object)[], JSON_UNESCAPED_UNICODE),
            '--user_json'     => json_encode(['CleanedBy' => 'SKIPPED'], JSON_UNESCAPED_UNICODE),
            '--status'        => 'SKIPPED',
        ]);

        return response()->json(['status' => 'skipped']);
    }

    /**
     * List prompt versions (family)
     */
    public function listPrompts(Request $request)
    {
        try {
            $family = $request->query('prompt_name', 'Default'); // family root
            $limit  = (int) $request->query('limit', 25);

            $rows = DB::connection('sqlsrv')->table('Prompts')
                ->where('PromptName', 'like', $family . '%')
                ->orderBy('LastUpdated', 'desc')
                ->orderBy('ID', 'desc')
                ->limit($limit)
                ->get();

            return response()->json([
                'prompt_name_family' => $family,
                'count'              => $rows->count(),
                'items'              => $rows,
            ]);
        } catch (\Exception $e) {
            Log::error("listPrompts error: ".$e->getMessage());
            return response()->json(['error' => 'Could not list prompt versions.'], 500);
        }
    }

    /**
     * Get latest (or exact) prompt
     */
    public function getPrompts(Request $request)
    {
        try {
            $family = $request->query('prompt_name', 'Default'); // e.g. "Default"
            $exact  = filter_var($request->query('exact', false), FILTER_VALIDATE_BOOLEAN);

            $q = DB::connection('sqlsrv')->table('Prompts');
            if ($exact) {
                $q->where('PromptName', $family);
            } else {
                $q->where('PromptName', 'like', $family . '%');
            }

            $row = $q->orderBy('LastUpdated', 'desc')
                     ->orderBy('ID', 'desc')
                     ->first();

            if (!$row) {
                return response()->json(['error' => 'No prompt found for: '.$family], 404);
            }

            return response()->json([
                'id'                   => $row->ID,
                'prompt_name'          => $row->PromptName,
                'system_prompt'        => $row->SystemPrompt,
                'user_prompt_template' => $row->UserPromptTemplate,
                'last_updated'         => $row->LastUpdated,
            ]);
        } catch (\Exception $e) {
            Log::error("getPrompts error: ".$e->getMessage());
            return response()->json(['error' => 'Could not load prompts.'], 500);
        }
    }

    /**
     * Save a NEW versioned prompt row (no UPDATE)
     */
    public function savePrompts(Request $request)
    {
        try {
            $family        = $request->input('prompt_name', 'Default');   // e.g. "Default"
            $versionLabel  = trim((string)$request->input('version_label', '')); // optional tag
            $versionedName = $versionLabel !== ''
                ? ($family . '_v' . preg_replace('/\s+/', '', $versionLabel))
                : ($family . '_v' . now()->format('Y-m-d_H-i-s'));

            $id = DB::connection('sqlsrv')->table('Prompts')->insertGetId([
                'PromptName'         => $versionedName,
                'SystemPrompt'       => $request->input('system_prompt', ''),
                'UserPromptTemplate' => $request->input('user_prompt_template', ''),
                'LastUpdated'        => now(),
            ]);

            return response()->json([
                'status'       => 'success',
                'message'      => 'New prompt version saved.',
                'id'           => $id,
                'prompt_name'  => $versionedName,
            ]);
        } catch (\Exception $e) {
            Log::error("savePrompts error: ".$e->getMessage());
            return response()->json(['error' => 'DB error saving prompts.'], 500);
        }
    }

    /**
     * Live log poller (used by Blade: route('cleaner.log'))
     * GET /app-log?pos=0  -> {pos, chunk}
     */
    public function appLog(Request $request)
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'cleaner_log.txt';
        $pos  = (int)$request->query('pos', 0);

        if (!is_file($path)) {
            return response()->json(['pos'=>0,'chunk'=>'']);
        }

        $size = filesize($path);
        if ($pos > $size) $pos = 0;

        $fh = fopen($path, 'rb');
        fseek($fh, $pos);
        $chunk = stream_get_contents($fh) ?: '';
        fclose($fh);

        return response()->json(['pos'=>$pos + strlen($chunk), 'chunk'=>$chunk]);
    }

    /**
     * Alias to keep older Blade/route code working if it called streamLog()
     */
    public function streamLog(Request $request)
    {
        return $this->appLog($request);
    }

    /**
     * Persist cleaned item
     * NOTE: If your Item_AI_Cleaned table does NOT have CleanedBy, remove that column below.
     */
    private function saveToCleanedTable(string $itemCode, string $originalDescription, array $data, string $cleanedBy): void
    {
        try {
            DB::connection('sqlsrv')->table('Item_AI_Cleaned')->updateOrInsert(
                ['ItemCode' => $itemCode],
                [
                    'OriginalDescription_Consolidated' => $originalDescription,
                    'AiBrand'            => $data['AiBrand'] ?? null,
                    'AiCompany'          => $data['AiCompany'] ?? null,
                    'AiDepartment'       => $data['AiDepartment'] ?? null,
                    'AiCategory'         => $data['AiCategory'] ?? null,
                    'AiSubCategory'      => $data['AiSubCategory'] ?? null,
                    'AiCoreCategory'     => $data['AiCoreCategory'] ?? null,
                    'AiVariant'          => $data['AiVariant'] ?? null,
                    'AiWeightPcs'        => $data['AiWeightPcs'] ?? null,
                    'AiUom'              => $data['AiUom'] ?? null,
                    'AiDescription'      => $data['AiDescription'] ?? null,
                    'AiShortDescription' => $data['AiShortDescription'] ?? null,
                    'CleanedBy'          => $cleanedBy, // remove if column absent
                ]
            );
        } catch (\Exception $e) {
            Log::error("Item_AI_Cleaned save error for {$itemCode}: ".$e->getMessage());
        }
    }

    private function getScriptEnvironmentVariables(): array
    {
        $dbHost = config('database.connections.sqlsrv.host');
        $dbPort = config('database.connections.sqlsrv.port');
        $dbServer = $dbPort ? "{$dbHost},{$dbPort}" : $dbHost;

        return [
            'DB_SERVER'      => $dbServer,
            'DB_DATABASE'    => config('database.connections.sqlsrv.database'),
            'DB_USERNAME'    => config('database.connections.sqlsrv.username'),
            'DB_PASSWORD'    => config('database.connections.sqlsrv.password'),
            'OPENAI_API_KEY' => env('OPENAI_API_KEY'),
        ];
    }

    private function runPythonScript(string $action, array $args = [])
    {
        $command = [$this->pythonExecutablePath, $this->pythonScriptPath, $action];
        foreach ($args as $k => $v) {
            $command[] = $k;
            $command[] = (string)$v;
        }

        $process = new Process($command, null, $this->getScriptEnvironmentVariables());

        try {
            $process->setTimeout(3600);
            $process->mustRun();
            $out = $process->getOutput();
            $err = $process->getErrorOutput();

            $decoded = json_decode($out, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                // Attach stderr into response for UI log
                if (is_array($decoded)) {
                    $decoded['log'] = $err;
                }
                return response()->json($decoded);
            }

            return response()->json(['error'=>'Invalid Python JSON','details'=>$out,'log'=>$err], 500);
        } catch (ProcessFailedException $e) {
            $err = $e->getProcess()->getErrorOutput();
            Log::error("Python failed ({$action}): ".$err);
            return response()->json(['error'=>'Python failed','details'=>$err], 500);
        }
    }
}
