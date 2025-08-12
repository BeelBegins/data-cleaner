{{-- FILE LOCATION: resources/views/data-cleaner.blade.php --}}

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI-Powered Data Cleaner</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Simple loading spinner */
        .loader {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="bg-gray-100 font-sans">

    <div class="container mx-auto p-4 md:p-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">AI-Powered Data Cleaner</h1>
        <p class="text-gray-600 mb-8">Review, correct, and approve AI-generated product data to continuously improve the model.</p>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Main Cleaning Interface -->
            <div class="lg:col-span-2 bg-white p-6 rounded-lg shadow-md">
                <h2 class="text-xl font-semibold mb-4">Product for Review</h2>
                
                <div id="loader" class="hidden flex justify-center items-center h-64">
                    <div class="loader"></div>
                </div>

                <div id="item-container" class="hidden">
                    <div class="mb-6 border-b pb-4">
                        <h3 class="font-bold text-gray-700">Original Description</h3>
                        <p id="original-description" class="text-gray-800 bg-gray-50 p-2 rounded mt-1"></p>
                    </div>

                    <form id="correction-form">
                        <input type="hidden" id="item-code" name="itemCode">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Dynamically generated fields will go here -->
                        </div>
                    </form>

                    <div class="mt-6 flex space-x-4">
                        <button id="approve-btn" class="bg-green-500 hover:bg-green-600 text-white font-bold py-2 px-4 rounded-lg transition duration-300">
                            Approve
                        </button>
                        <button id="save-correction-btn" class="bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 px-4 rounded-lg transition duration-300">
                            Save Correction & Train AI
                        </button>
                         <button id="skip-btn" class="bg-gray-500 hover:bg-gray-600 text-white font-bold py-2 px-4 rounded-lg transition duration-300">
                            Skip Item
                        </button>
                    </div>
                </div>
                 <div id="no-more-items" class="hidden text-center text-gray-500 py-16">
                    <p class="text-2xl">🎉</p>
                    <p class="mt-2 font-semibold">All items have been processed!</p>
                </div>
            </div>

            <!-- Prompt Management -->
            <div class="bg-white p-6 rounded-lg shadow-md">
                <h2 class="text-xl font-semibold mb-4">AI Prompt Management</h2>
                <form id="prompt-form">
                    <div class="mb-4">
                        <label for="system-prompt" class="block text-sm font-medium text-gray-700">System Prompt</label>
                        <textarea id="system-prompt" rows="8" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"></textarea>
                    </div>
                    <div class="mb-4">
                        <label for="user-prompt" class="block text-sm font-medium text-gray-700">User Prompt Template</label>
                        <textarea id="user-prompt" rows="12" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"></textarea>
                    </div>
                    <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-lg transition duration-300">
                        Save Prompts
                    </button>
                </form>
            </div>

        </div>
    </div>

    <script>
        // --- DOM Elements ---
        const loader = document.getElementById('loader');
        const itemContainer = document.getElementById('item-container');
        const noMoreItems = document.getElementById('no-more-items');
        const originalDescriptionEl = document.getElementById('original-description');
        const correctionForm = document.getElementById('correction-form');
        const itemCodeInput = document.getElementById('item-code');
        const approveBtn = document.getElementById('approve-btn');
        const saveCorrectionBtn = document.getElementById('save-correction-btn');
        const skipBtn = document.getElementById('skip-btn');
        const promptForm = document.getElementById('prompt-form');
        const systemPromptEl = document.getElementById('system-prompt');
        const userPromptEl = document.getElementById('user-prompt');

        // --- State ---
        let currentItem = null;

        // --- Functions ---
        
        /**
         * Fetches the next item from the backend and displays it.
         */
        async function fetchNextItem() {
            showLoader(true);
            try {
                const response = await fetch('{{ route("cleaner.next") }}');
                if (response.status === 500) {
                    const errorData = await response.json();
                    alert('An error occurred on the server: ' + errorData.error);
                    showNoMoreItems(); // Stop trying if there's a server error
                    return;
                }
                if (!response.ok) throw new Error('Network response was not ok.');
                
                const data = await response.json();

                if (data && data.itemCode) {
                    currentItem = data;
                    displayItem(data);
                } else {
                    showNoMoreItems();
                }
            } catch (error) {
                console.error('Error fetching next item:', error);
                alert('Failed to fetch the next item. Please check the console for errors.');
            } finally {
                showLoader(false);
            }
        }

        /**
         * Displays the fetched item data in the form.
         */
        function displayItem(item) {
            originalDescriptionEl.textContent = item.originalDescription;
            itemCodeInput.value = item.itemCode;

            // Clear previous form fields
            correctionForm.querySelector('.grid').innerHTML = '';

            // Create new form fields for each AI result
            for (const key in item.aiResults) {
                const value = item.aiResults[key] || ''; // Use empty string for null values
                const fieldHtml = `
                    <div>
                        <label for="${key}" class="block text-sm font-medium text-gray-700">${key}</label>
                        <input type="text" id="${key}" name="${key}" value="${value}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    </div>
                `;
                correctionForm.querySelector('.grid').insertAdjacentHTML('beforeend', fieldHtml);
            }
        }

        /**
         * Processes the current item, either as approved or with corrections.
         */
        async function processItem(isApproved) {
            const formData = new FormData(correctionForm);
            const correctedData = isApproved ? currentItem.aiResults : Object.fromEntries(formData.entries());
            
            showLoader(true);
            try {
                const response = await fetch('{{ route("cleaner.process") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        itemCode: currentItem.itemCode,
                        originalDescription: currentItem.originalDescription,
                        isApproved: isApproved,
                        correctedData: correctedData
                    })
                });

                if (!response.ok) throw new Error('Failed to process item.');
                
                // Fetch the next item after successful processing
                fetchNextItem();
            } catch (error) {
                console.error('Error processing item:', error);
                alert('Failed to process the item. Please check the console.');
                showLoader(false);
            }
        }

        /**
         * Fetches and displays the current AI prompts.
         */
        async function fetchPrompts() {
            try {
                const response = await fetch('{{ route("cleaner.prompts.get") }}');
                const data = await response.json();
                systemPromptEl.value = data.system_prompt;
                userPromptEl.value = data.user_prompt_template;
            } catch (error) {
                console.error('Error fetching prompts:', error);
            }
        }

        /**
         * Saves the modified prompts to the backend.
         */
        async function savePrompts(event) {
            event.preventDefault();
            const systemPrompt = systemPromptEl.value;
            const userPrompt = userPromptEl.value;

            try {
                const response = await fetch('{{ route("cleaner.prompts.save") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        system_prompt: systemPrompt,
                        user_prompt_template: userPrompt
                    })
                });

                if (!response.ok) throw new Error('Failed to save prompts.');
                alert('Prompts saved successfully!');
            } catch (error) {
                console.error('Error saving prompts:', error);
                alert('Failed to save prompts. Please check the console.');
            }
        }

        function showLoader(isLoading) {
            if (isLoading) {
                loader.classList.remove('hidden');
                itemContainer.classList.add('hidden');
                noMoreItems.classList.add('hidden');
            } else {
                loader.classList.add('hidden');
                itemContainer.classList.remove('hidden');
            }
        }
        
        function showNoMoreItems() {
            loader.classList.add('hidden');
            itemContainer.classList.add('hidden');
            noMoreItems.classList.remove('hidden');
        }

        // --- Event Listeners ---
        document.addEventListener('DOMContentLoaded', () => {
            fetchNextItem();
            fetchPrompts();
        });
        approveBtn.addEventListener('click', () => processItem(true));
        saveCorrectionBtn.addEventListener('click', () => processItem(false));
        skipBtn.addEventListener('click', fetchNextItem);
        promptForm.addEventListener('submit', savePrompts);

    </script>
</body>
</html>
