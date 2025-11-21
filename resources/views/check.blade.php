<!doctype html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Domain Checker</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">

    <div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-lg">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800">Bulk Name Checker</h1>
            <p class="text-gray-500 text-sm mt-2">Enter multiple names (one per line) to check .com and .ca</p>
        </div>

        <div class="space-y-4">
            <div class="relative">
                <textarea id="nameInput" rows="6" placeholder="Example:&#10;logibambin&#10;coucouapp&#10;garderie360"
                    class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-indigo-500 transition-colors text-lg font-mono"></textarea>
            </div>

            <button onclick="checkDomains()"
                class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-4 rounded-lg transition duration-300 ease-in-out transform active:scale-95 shadow-lg flex justify-center items-center gap-2">
                <i class="fas fa-layer-group"></i>
                Check All Names
            </button>
        </div>

        <!-- Results Container -->
        <div id="results" class="mt-8 space-y-4 hidden">
            <div class="flex justify-between items-end border-b pb-2">
                <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Results</h3>
                <button onclick="clearResults()" class="text-xs text-indigo-500 hover:text-indigo-700">Clear</button>
            </div>

            <!-- Result Items will be injected here -->
            <div id="resultsList" class="space-y-4"></div>

            <!-- Copy Button -->
            <button id="copyBtn" onclick="copyAvailable()"
                class="w-full bg-gray-800 hover:bg-gray-900 text-white font-bold py-3 px-4 rounded-lg transition-all duration-300 ease-in-out flex justify-center items-center gap-2 shadow-md">
                <i class="fas fa-copy"></i>
                Copy Available (.com & .ca)
            </button>
        </div>

        <p class="text-xs text-gray-400 mt-6 text-center">
            *Checks DNS records. Green means likely available.
        </p>
    </div>

    <script>
        let scanData = {};

        function clearResults() {
            document.getElementById('nameInput').value = '';
            document.getElementById('results').classList.add('hidden');
            document.getElementById('resultsList').innerHTML = '';
            scanData = {};
        }

        async function checkDomains() {
            const input = document.getElementById('nameInput');
            const resultsContainer = document.getElementById('results');
            const resultsList = document.getElementById('resultsList');

            // Get names: split by newline, trim, remove empty lines
            let rawLines = input.value.split('\n');
            let names = rawLines
                .map(l => l.trim().toLowerCase().replace(/[^a-z0-9-]/g, ''))
                .filter(l => l.length > 0);

            if (names.length === 0) return;

            // Reset UI for new check
            resultsList.innerHTML = '';
            resultsContainer.classList.remove('hidden');
            scanData = {};

            // Create placeholder cards for each name
            names.forEach((name, index) => {
                // Initialize state
                scanData[name] = {
                    com: 'pending',
                    ca: 'pending'
                };

                const rowId = `row-${index}`;
                resultsList.insertAdjacentHTML('beforeend', createRowHtml(name, rowId));

                // Check domains for this name
                checkAndRender(name, 'com', `${rowId}-com`);
                checkAndRender(name, 'ca', `${rowId}-ca`);
            });
        }

        function createRowHtml(name, rowId) {
            return `
                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                    <div class="font-bold text-gray-800 mb-3 text-lg capitalize">${name}</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div id="${rowId}-com">${renderLoading('.com')}</div>
                        <div id="${rowId}-ca">${renderLoading('.ca')}</div>
                    </div>
                </div>
            `;
        }

        async function checkAndRender(name, tld, elementId) {
            const element = document.getElementById(elementId);
            const status = await checkSingleDomain(name, tld);

            // Update state
            if (scanData[name]) {
                scanData[name][tld] = status;
            }

            element.innerHTML = renderMiniResult(name, tld, status);
        }

        async function checkSingleDomain(name, tld) {
            const domain = `${name}.${tld}`;
            // Using Google's Public DNS API
            const url = `https://dns.google/resolve?name=${domain}&type=A`;

            try {
                const response = await fetch(url);
                const data = await response.json();

                // Status 0 means "No Error" (Found records -> Taken)
                // Status 3 means "NXDOMAIN" (Non-Existent Domain -> Likely Available)
                if (data.Status === 3) {
                    return 'available';
                } else if (data.Status === 0) {
                    return 'taken';
                } else {
                    return 'taken';
                }
            } catch (error) {
                console.error(error);
                return 'error';
            }
        }

        function copyAvailable() {
            // Filter names where both com and ca are 'available'
            const validNames = Object.keys(scanData).filter(name => {
                return scanData[name].com === 'available' && scanData[name].ca === 'available';
            });

            const btn = document.getElementById('copyBtn');
            const originalContent = '<i class="fas fa-copy"></i> Copy Available (.com & .ca)';

            if (validNames.length === 0) {
                btn.innerHTML = '<i class="fas fa-exclamation-circle"></i> None available';
                setTimeout(() => btn.innerHTML = originalContent, 2000);
                return;
            }

            const textToCopy = validNames.join('\n');

            // Copy using textarea hack for iframe compatibility
            const textArea = document.createElement("textarea");
            textArea.value = textToCopy;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand("copy");
            document.body.removeChild(textArea);

            // Success Feedback
            btn.classList.remove('bg-gray-800', 'hover:bg-gray-900');
            btn.classList.add('bg-green-600', 'hover:bg-green-700');
            btn.innerHTML = `<i class="fas fa-check"></i> Copied ${validNames.length} names`;

            setTimeout(() => {
                btn.innerHTML = originalContent;
                btn.classList.add('bg-gray-800', 'hover:bg-gray-900');
                btn.classList.remove('bg-green-600', 'hover:bg-green-700');
            }, 2000);
        }

        function renderLoading(tld) {
            return `
                <div class="flex items-center justify-center gap-2 p-2 bg-white rounded border border-gray-100 text-gray-400 text-sm">
                    <span class="animate-spin h-3 w-3 border-2 border-gray-300 border-t-indigo-500 rounded-full"></span>
                    ${tld}
                </div>
            `;
        }

        function renderMiniResult(name, tld, status) {
            if (status === 'available') {
                return `
                    <div class="flex items-center justify-between px-3 py-2 bg-green-100 rounded border border-green-200 text-green-800">
                        <span class="font-semibold text-sm">.${tld}</span>
                        <i class="fas fa-check text-green-600"></i>
                    </div>
                `;
            } else {
                return `
                    <div class="flex items-center justify-between px-3 py-2 bg-red-50 rounded border border-red-100 text-red-400 opacity-70">
                        <span class="font-semibold text-sm">.${tld}</span>
                        <span class="text-xs uppercase">Taken</span>
                    </div>
                `;
            }
        }
    </script>
</body>

</html>
