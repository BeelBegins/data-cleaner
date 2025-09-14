{{-- FILE: resources/views/data-cleaner.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AI-Powered Data Cleaner</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .loader{border:4px solid #f3f3f3;border-top:4px solid #3498db;border-radius:50%;width:36px;height:36px;animation:spin 1s linear infinite}
    @keyframes spin{0%{transform:rotate(0)}100%{transform:rotate(360deg)}}
    .field-helper{display:block}
    .logbox{white-space:pre-wrap;font-family:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace}
  </style>
</head>
<body class="bg-gray-100">
  <div class="container mx-auto p-4 md:p-8">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">AI-Powered Data Cleaner</h1>
    <p class="text-gray-600 mb-8">Review, correct, approve, or skip. All actions are logged in real-time.</p>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
      <!-- LEFT: main -->
      <div class="lg:col-span-2 space-y-8">
        <!-- Auto mode -->
        <div class="bg-white rounded-lg shadow p-6">
          <h2 class="text-xl font-semibold mb-4">Automatic Batch Processing</h2>
          <div class="flex items-end gap-4">
            <div>
              <label for="batch-size" class="block text-sm font-medium text-gray-700">Items per Batch</label>
              <input id="batch-size" type="number" value="10" class="mt-1 block w-28 rounded-md border-gray-300 shadow-sm" />
            </div>
            <button id="run-automatic-btn" class="bg-red-600 hover:bg-red-700 text-white font-bold px-4 py-2 rounded">Run Automatic</button>
            <button id="stop-automatic-btn" class="bg-gray-600 hover:bg-gray-700 text-white font-bold px-4 py-2 rounded ml-2" style="display:none;">Stop</button>
            <div>
              <label for="batch-size" class="block text-sm font-medium text-gray-700">Items per Batch</label>
              <input id="batch-size" type="number" value="10" class="mt-1 block w-28 rounded-md border-gray-300 shadow-sm" />
            </div>
            <button id="run-automatic-btn" class="bg-red-600 hover:bg-red-700 text-white font-bold px-4 py-2 rounded">Run Automatic</button>
            <button id="stop-automatic-btn" class="bg-gray-600 hover:bg-gray-700 text-white font-bold px-4 py-2 rounded ml-2" style="display:none;">Stop</button>
          </div>
        </div>

        <!-- Interactive -->
        <div class="bg-white rounded-lg shadow p-6">
          <h2 class="text-xl font-semibold mb-4">Interactive Correction</h2>
          <div class="flex gap-3 items-center">
            <button id="start-interactive-btn" class="bg-teal-600 hover:bg-teal-700 text-white font-bold px-4 py-2 rounded">Start Session</button>
            <div id="loader" class="hidden items-center"><div class="loader"></div></div>
          </div>

          <div id="item-container" class="hidden mt-4">
            <div class="mb-4">
              <h3 class="font-semibold text-gray-700 mb-1">Original Description</h3>
              <p id="original-description" class="bg-gray-50 rounded p-2"></p>
            </div>

            <form id="correction-form">
              <input type="hidden" id="item-code" name="itemCode">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4"><!-- fields inserted here --></div>
              <!-- brand suggestions datalist -->
              <datalist id="brand-datalist"></datalist>
            </form>

            <div class="mt-6 flex flex-wrap gap-3">
              <button id="approve-btn" class="bg-green-600 hover:bg-green-700 text-white font-bold px-4 py-2 rounded">Approve</button>
              <button id="save-correction-btn" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-4 py-2 rounded">Save Correction & Train</button>
              <button id="skip-btn" class="bg-gray-600 hover:bg-gray-700 text-white font-bold px-4 py-2 rounded">Skip</button>
            </div>
          </div>

          <div id="no-more-items" class="hidden text-center text-gray-500 py-16">
            <p class="text-2xl">🎉</p>
            <p class="mt-2 font-semibold">All items processed!</p>
          </div>
        </div>
      </div>

      <!-- RIGHT: prompts & logs -->
      <div class="space-y-8">
        <div class="bg-white rounded-lg shadow p-6">
          <h2 class="text-xl font-semibold mb-4">AI Prompt Management</h2>
          <form id="prompt-form" class="space-y-3">
            <div>
              <label for="system-prompt" class="block text-sm font-medium text-gray-700">System Prompt</label>
              <textarea id="system-prompt" rows="7" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
            </div>
            <div>
              <label for="user-prompt" class="block text-sm font-medium text-gray-700">User Prompt Template</label>
              <textarea id="user-prompt" rows="10" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
            </div>
            <button class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-4 py-2 rounded">Save New Version</button>
          </form>
        </div>

        <div class="bg-gray-900 rounded-lg shadow p-6">
          <h2 class="text-xl font-semibold text-white mb-4">Real-Time Log</h2>
          <div id="client-log" class="logbox text-xs text-gray-200 h-28 overflow-y-auto bg-black/40 rounded p-2 mb-3"></div>
          <div id="server-log" class="logbox text-xs text-green-300 h-64 overflow-y-auto bg-black/60 rounded p-2"></div>
        </div>
      </div>
    </div>
  </div>

<script>
  // --- Server data injection ---
  const guideData = {!! $guideData !!};
  const brandSuggestions = {!! $brandSuggestions !!};

  // --- DOM refs ---
  const loader = document.getElementById('loader');
  const itemContainer = document.getElementById('item-container');
  const noMoreItems = document.getElementById('no-more-items');
  const originalDescriptionEl = document.getElementById('original-description');
  const correctionForm = document.getElementById('correction-form');
  const itemCodeInput = document.getElementById('item-code');

  const startBtn = document.getElementById('start-interactive-btn');
  const approveBtn = document.getElementById('approve-btn');
  const saveBtn = document.getElementById('save-correction-btn');
  const skipBtn = document.getElementById('skip-btn');

  const runAutomaticBtn = document.getElementById('run-automatic-btn');
  const batchSizeInput = document.getElementById('batch-size');

  const promptForm = document.getElementById('prompt-form');
  const systemPromptEl = document.getElementById('system-prompt');
  const userPromptEl = document.getElementById('user-prompt');

  const clientLog = document.getElementById('client-log');
  const serverLog = document.getElementById('server-log');
  const brandDatalist = document.getElementById('brand-datalist');

  let currentItem = null;
  let logPos = 0; // tail pointer for server log

  // fill brand datalist once
  if (Array.isArray(brandSuggestions)) {
    brandDatalist.innerHTML = brandSuggestions.map(b => `<option value="${String(b).replace(/"/g,'&quot;')}"></option>`).join('');
  }

  function clientLogAdd(msg){
    const line = `[client] ${new Date().toLocaleTimeString()} ${msg}\n`;
    clientLog.textContent += line;
    clientLog.scrollTop = clientLog.scrollHeight;
  }

  async function pollServerLog(){
    try{
      const res = await fetch('{{ route("cleaner.log") }}?pos='+logPos);
      if (!res.ok) return;
      const data = await res.json();
      if (typeof data.pos === 'number') logPos = data.pos;
      if (data.chunk){
        serverLog.textContent += data.chunk;
        serverLog.scrollTop = serverLog.scrollHeight;
      }
    }catch(e){ /* ignore transient */ }
  }
  setInterval(pollServerLog, 1800);

  // ---- Guide helpers (aliases + validation) ----
  const DEPT_ALIASES = {'Sports and Toys':'Sports & Toys','FMCG Non-Food':'FMCG Non Food','Stationery':'Stationary'};
  const CAT_ALIASES  = {'Toys':'Toys & Sports','Toy':'Toys & Sports'};
  const SUB_ALIASES  = {'Action Figures':'Toys (general)','Action Figure':'Toys (general)','Thermos':'Drinkware','Flask':'Drinkware','Water Bottle':'Drinkware'};

  function norm(v, map){ if(!v) return ''; v=v.trim(); return map[v] || v; }
  function getCats(d){ return guideData[d] ? Object.keys(guideData[d]) : []; }
  function getSubs(d,c){ return (guideData[d] && guideData[d][c]) ? guideData[d][c] : []; }
  function bestMatch(options, wanted){
    if(!options || !options.length) return '';
    if(!wanted) return options[0];
    const w = wanted.toLowerCase();
    const exact = options.find(o=>o.toLowerCase()===w);
    if (exact) return exact;
    const contains = options.find(o=>o.toLowerCase().includes(w));
    return contains || options[0];
  }

  function validateAgainstGuide(dept, cat, sub){
    const d = norm(dept, DEPT_ALIASES);
    const c = norm(cat, CAT_ALIASES);
    const s = norm(sub, SUB_ALIASES);

    const hasDept = !!guideData[d];
    const cats = hasDept ? getCats(d) : [];
    const hasCat = hasDept && cats.includes(c);
    const subs = hasCat ? getSubs(d, c) : [];
    const hasSub = hasCat && subs.includes(s);

    let suggestDept = d, suggestCat = c, suggestSub = s;
    if(!hasDept){ const allD = Object.keys(guideData); suggestDept = /toy/i.test(d) ? 'Sports & Toys' : bestMatch(allD, d); }
    if(!hasCat){ suggestCat = bestMatch(getCats(suggestDept), c); }
    if(!hasSub){ suggestSub = bestMatch(getSubs(suggestDept, suggestCat), s); }

    return { okDept:hasDept, okCat:hasCat, okSub:hasSub, dept:d, cat:c, sub:s, suggestDept, suggestCat, suggestSub };
  }

  function chip(text, onClick){
    const b=document.createElement('button');
    b.type='button'; b.className='inline-block text-xs px-2 py-1 rounded border border-indigo-300 hover:bg-indigo-50 mr-2 mt-1';
    b.textContent=text; b.addEventListener('click', onClick); return b;
  }
  function markInvalid(el, message, suggestions=[]){
    el.classList.add('border-red-500','bg-red-50');
    let help = el.parentElement.querySelector('.field-helper'); if(!help){ help = document.createElement('div'); help.className='field-helper text-xs text-red-700 mt-1'; el.parentElement.appendChild(help); }
    help.innerHTML = message ? String(message)+' ' : '';
    suggestions.forEach(s=>help.appendChild(s));
  }
  function clearInvalid(el){
    el.classList.remove('border-red-500','bg-red-50');
    const help = el.parentElement.querySelector('.field-helper'); if(help) help.remove();
  }
  function renderSelect(id,label,options){ const opts = `<option value="">-- Select --</option>` + (options||[]).map(o=>`<option value="${o}">${o}</option>`).join(''); return `<div><label for="${id}" class="block text-sm font-medium text-gray-700">${label}</label><select id="${id}" name="${id}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">${opts}</select></div>`; }
  function renderInput(id,label,val=''){ return `<div><label for="${id}" class="block text-sm font-medium text-gray-700">${label}</label><input type="text" id="${id}" name="${id}" value="${val||''}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></div>`; }

  // Python → Form ids
  const PY_TO_FORM = {
    brand:'AiBrand', company:'AiCompany', department:'AiDepartment', category:'AiCategory', subcategory:'AiSubCategory',
    core_category:'AiCoreCategory', variant:'AiVariant', weight_pcs:'AiWeightPcs', uom:'AiUom',
    new_description:'AiDescription', short_description:'AiShortDescription'
  };

  function showLoader(v){ loader.classList.toggle('hidden', !v); if(v) itemContainer.classList.add('hidden'); }
  function showNoMore(){ showLoader(false); itemContainer.classList.add('hidden'); noMoreItems.classList.remove('hidden'); }

  // -------- Prompts (versioned) --------
  async function fetchPrompts() {
    try {
      const response = await fetch('{{ route("cleaner.prompts.get") }}?prompt_name=Default');
      const data = await response.json();
      if (response.ok) {
        systemPromptEl.value = data.system_prompt || '';
        userPromptEl.value   = data.user_prompt_template || '';
        clientLogAdd(`Loaded prompt: ${data.prompt_name}`);
      } else {
        alert('Error loading prompts: ' + (data.error || 'Unknown error'));
      }
    } catch (err) {
      alert('Error loading prompts');
    }
  }

  async function savePrompts(ev){
    ev.preventDefault();
    clientLogAdd('Saving prompts...');
    const promptName   = 'Default';
    const versionLabel = prompt('Optional version label (e.g., "BlueTest", leave blank for timestamp):', '') || '';
    const payload = {
      prompt_name: promptName,
      version_label: versionLabel,
      system_prompt: systemPromptEl.value,
      user_prompt_template: userPromptEl.value
    };
    const res = await fetch('{{ route("cleaner.prompts.save") }}', {
      method:'POST',
      headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
      body: JSON.stringify(payload)
    });
    const d = await res.json();
    if(res.ok){ alert('New prompt version saved.'); clientLogAdd(`Saved new prompt version: ${d.prompt_name} (ID ${d.id})`); }
    else { alert(d.error || 'Failed to save prompts.'); }
  }

  // -------- Item UI --------
  function displayItem(item){
    const ai = item.aiResults || {};
    originalDescriptionEl.textContent = item.originalDescription || '';
    itemCodeInput.value = item.itemCode || '';

    const grid = correctionForm.querySelector('.grid');
    grid.innerHTML = '';

    // classification selects
    const deptList = Object.keys(guideData);
    grid.insertAdjacentHTML('beforeend', renderSelect('AiDepartment','AiDepartment', deptList));
    grid.insertAdjacentHTML('beforeend', renderSelect('AiCategory','AiCategory', []));
    grid.insertAdjacentHTML('beforeend', renderSelect('AiSubCategory','AiSubCategory', []));

    // text inputs
    grid.insertAdjacentHTML('beforeend', renderInput('AiBrand','AiBrand'));
    grid.insertAdjacentHTML('beforeend', renderInput('AiCompany','AiCompany'));
    grid.insertAdjacentHTML('beforeend', renderInput('AiCoreCategory','AiCoreCategory'));
    grid.insertAdjacentHTML('beforeend', renderInput('AiVariant','AiVariant'));
    grid.insertAdjacentHTML('beforeend', renderInput('AiWeightPcs','AiWeightPcs'));
    grid.insertAdjacentHTML('beforeend', renderInput('AiUom','AiUom'));
    grid.insertAdjacentHTML('beforeend', renderInput('AiDescription','AiDescription'));
    grid.insertAdjacentHTML('beforeend', renderInput('AiShortDescription','AiShortDescription'));

    // brand datalist hookup
    const brandEl = document.getElementById('AiBrand');
    if (brandEl) brandEl.setAttribute('list','brand-datalist');

    // prefill non-classification fields
    Object.entries(PY_TO_FORM).forEach(([pyKey, id])=>{
      if(['department','category','subcategory'].includes(pyKey)) return;
      const el=document.getElementById(id); if(!el) return;
      const val = ai[pyKey] ?? '';
      el.value = (typeof val === 'number') ? String(val) : (val || '');
    });

    const deptEl = document.getElementById('AiDepartment');
    const catEl  = document.getElementById('AiCategory');
    const subEl  = document.getElementById('AiSubCategory');

    function fillCats(d){
      const cats = getCats(d);
      catEl.innerHTML = `<option value="">-- Select --</option>` + cats.map(c=>`<option value="${c}">${c}</option>`).join('');
      subEl.innerHTML = `<option value="">-- Select --</option>`;
    }
    function fillSubs(d,c){
      const subs = getSubs(d,c);
      subEl.innerHTML = `<option value="">-- Select --</option>` + subs.map(s=>`<option value="${s}">${s}</option>`).join('');
    }

    deptEl.addEventListener('change', ()=> fillCats(deptEl.value));
    catEl.addEventListener('change', ()=> fillSubs(deptEl.value, catEl.value));

    // validate AI suggestions
    const chk = validateAgainstGuide(ai.department || '', ai.category || '', ai.subcategory || '');

    const useDept = chk.okDept ? chk.dept : chk.suggestDept; deptEl.value = useDept; fillCats(useDept);
    const useCat  = (chk.okDept && chk.okCat) ? chk.cat : chk.suggestCat; catEl.value = useCat; fillSubs(useDept,useCat);
    const useSub  = (chk.okDept && chk.okCat && chk.okSub) ? chk.sub : chk.suggestSub; subEl.value = useSub;

    // chips if invalid
    if(!chk.okDept){ markInvalid(deptEl, 'Dept not in guide. Suggested: ', [chip(chk.suggestDept, ()=>{ clearInvalid(deptEl); deptEl.value=chk.suggestDept; fillCats(chk.suggestDept); })]); } else { clearInvalid(deptEl); }
    if(!chk.okCat){ markInvalid(catEl, 'Category invalid. Suggested: ', [chip(chk.suggestCat, ()=>{ clearInvalid(catEl); catEl.value=chk.suggestCat; fillSubs(deptEl.value, chk.suggestCat); })]); } else { clearInvalid(catEl); }
    if(!chk.okSub){ markInvalid(subEl, 'Subcategory invalid. Suggested: ', [chip(chk.suggestSub, ()=>{ clearInvalid(subEl); subEl.value=chk.suggestSub; })]); } else { clearInvalid(subEl); }

    itemContainer.classList.remove('hidden');
  }

  async function fetchNextItem(){
    clientLogAdd('Clicked: Fetch Next Item');
    showLoader(true);
    try{
      const res = await fetch('{{ route("cleaner.next") }}');
      const data = await res.json();
      if (res.status >= 500) { alert(data.details || data.error || 'Server Error'); showNoMore(); return; }
      if (data && data.itemCode) { currentItem = data; displayItem(data); }
      else { showNoMore(); }
    }catch(e){
      alert('Failed to fetch next item'); showNoMore();
    }finally{ showLoader(false); }
  }

  async function processItem(isApproved){
    if(!currentItem) return;
    clientLogAdd('Clicked: ' + (isApproved ? 'Approve' : 'Save Correction'));
    const formData = new FormData(correctionForm);
    const fields = ['AiBrand','AiCompany','AiDepartment','AiCategory','AiSubCategory','AiCoreCategory','AiVariant','AiWeightPcs','AiUom','AiDescription','AiShortDescription'];
    const corrected = {};
    fields.forEach(k=> corrected[k] = formData.get(k) || '');

    showLoader(true);
    try{
      const res = await fetch('{{ route("cleaner.process") }}', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body: JSON.stringify({
          itemCode: currentItem.itemCode,
          originalDescription: currentItem.originalDescription,
          isApproved: isApproved,
          correctedData: {
            ...corrected,
            ProposedSubcategoryText: currentItem.aiResults?.proposed_subcategory_text || ''
          },
          initialAiResponse: currentItem.aiResults || {}
        })
      });
      const data = await res.json();
      if(!res.ok) throw new Error(data.details || data.error || 'Process failed');
      fetchNextItem();
    }catch(e){ alert(e.message || 'Process failed'); showLoader(false); }
  }

  async function runAutomatic(){
    clientLogAdd('Clicked: Run Automatic');
    runAutomaticBtn.disabled = true; runAutomaticBtn.textContent = 'Processing...';
    try{
      const res = await fetch('{{ route("cleaner.automatic.run") }}', {
        method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body: JSON.stringify({batch_size: batchSizeInput.value})
      });
      const data = await res.json();
      if(!res.ok) alert(data.details || data.error || 'Batch failed');
      else clientLogAdd(`Batch processed: ${data.processed_count ?? 0}`);
    }catch(e){ alert('Batch failed'); }
    runAutomaticBtn.disabled = false; runAutomaticBtn.textContent = 'Run Automatic';
  }

  async function skipCurrent(){
    if(!currentItem) return;
    clientLogAdd('Clicked: Skip');
    try{
      const res = await fetch('{{ route("cleaner.skip") }}', {
        method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},
        body: JSON.stringify({ itemCode: currentItem.itemCode, originalDescription: currentItem.originalDescription })
      });
      await res.json();
      fetchNextItem();
    }catch(e){ /* ignore */ }
  }

  // listeners
  document.addEventListener('DOMContentLoaded', ()=>{ fetchPrompts(); pollServerLog(); });
  promptForm.addEventListener('submit', savePrompts);
  startBtn.addEventListener('click', fetchNextItem);
  approveBtn.addEventListener('click', ()=>processItem(true));
  saveBtn.addEventListener('click', ()=>processItem(false));
  skipBtn.addEventListener('click', skipCurrent);
  runAutomaticBtn.addEventListener('click', runAutomatic);
</script>
</body>
</html>
