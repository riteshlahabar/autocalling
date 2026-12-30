<script>
(function() {
    'use strict';
    
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    // ============================================
    // TOAST NOTIFICATION HELPER
    // ============================================
    function showToast(toastId, message) {
        const toastElement = document.getElementById(toastId);
        const messageElement = document.getElementById(toastId === 'successToast' ? 'successMessage' : 'errorMessage');
        messageElement.textContent = message;
        const toast = new bootstrap.Toast(toastElement);
        toast.show();
    }

    // ============================================
    // SPREADSHEET DROPDOWN CHANGE (Load Tabs)
    // ============================================
    document.querySelectorAll('.spreadsheet-select').forEach(select => {
        select.addEventListener('change', async function() {
            const callerId = this.dataset.caller;
            const spreadsheetId = this.value;
            const tabSelect = document.querySelector(`.tab-select[data-caller="${callerId}"]`);
            const loadBtn = document.querySelector(`.load-form[data-caller="${callerId}"] .load-btn`);

            // Reset states
            tabSelect.innerHTML = '<option value="">Select Tab</option>';
            tabSelect.disabled = true;
            loadBtn.disabled = true;
            document.getElementById(`spreadsheet_${callerId}`).value = '';
            document.getElementById(`tab_${callerId}`).value = '';

            if (!spreadsheetId) return;

            // Fetch tabs from Google Sheets
            try {
                const response = await fetch(`/google/spreadsheets/${encodeURIComponent(spreadsheetId)}/tabs`, {
                    headers: { 
                        'X-CSRF-TOKEN': csrfToken, 
                        'Accept': 'application/json' 
                    }
                });

                if (!response.ok) throw new Error('Failed to fetch tabs');
                
                const data = await response.json();
                const tabs = data.tabs || [];

                // Populate tab dropdown
                tabs.forEach(tab => {
                    const option = document.createElement('option');
                    option.value = tab;
                    option.textContent = tab;
                    tabSelect.appendChild(option);
                });

                tabSelect.disabled = tabs.length === 0;
                document.getElementById(`spreadsheet_${callerId}`).value = spreadsheetId;

            } catch (error) {
                console.error('Tabs error:', error);
                showToast('errorToast', 'Could not load tabs: ' + error.message);
            }
        });
    });

    // ============================================
    // TAB DROPDOWN CHANGE (Enable Load Button)
    // ============================================
    document.querySelectorAll('.tab-select').forEach(select => {
        select.addEventListener('change', function() {
            const callerId = this.dataset.caller;
            const loadBtn = document.querySelector(`.load-form[data-caller="${callerId}"] .load-btn`);
            document.getElementById(`tab_${callerId}`).value = this.value;
            loadBtn.disabled = !this.value;
        });
    });

    // ============================================
    // LOAD DATA FORM SUBMISSION
    // ============================================
    document.querySelectorAll('.load-form').forEach(form => {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const callerId = this.dataset.caller;
            const loadBtn = this.querySelector('.load-btn');
            const progressBar = document.getElementById(`progressBar_${callerId}`);
            const progressContainer = document.getElementById(`progress_${callerId}`);
            const progressText = document.getElementById(`progressText_${callerId}`);

            // Show loading state
            loadBtn.disabled = true;
            loadBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Loading...';
            progressContainer.style.display = 'block';
            progressText.style.display = 'block';

            try {
                // Animate progress bar
                let progress = 0;
                const interval = setInterval(() => {
                    progress += Math.random() * 15;
                    if (progress > 90) progress = 90;
                    progressBar.style.width = progress + '%';
                    progressText.textContent = `Loading... ${Math.round(progress)}%`;
                }, 200);

                // Submit form
                const formData = new FormData(this);
                const response = await fetch(this.action, {
                    method: 'POST',
                    body: formData,
                    headers: { 
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                clearInterval(interval);
                progressBar.style.width = '100%';
                progressText.textContent = 'Complete!';

                const result = await response.json();
                
                // Reset UI after delay
                setTimeout(() => {
                    progressContainer.style.display = 'none';
                    progressText.style.display = 'none';
                    loadBtn.disabled = false;
                    loadBtn.innerHTML = '<i class="iconoir-download me-1"></i>Load Data';
                    
                    if (result.success) {
                        // Show success + warnings
                        let message = result.message || '✅ Data loaded successfully!';
                        
                        if (result.warnings && result.warnings.length > 0) {
                            console.log('Import warnings:', result.warnings);
                            message += `\n\n⚠️ ${result.warnings.length} warnings (see console)`;
                        }
                        
                        showToast('successToast', message);
                        setTimeout(() => location.reload(), 2000);
                    } else {
                        throw new Error(result.message || 'Failed to load data');
                    }
                }, 500);

            } catch (error) {
                // Error handling
                progressContainer.style.display = 'none';
                progressText.style.display = 'none';
                loadBtn.disabled = false;
                loadBtn.innerHTML = '<i class="iconoir-download me-1"></i>Load Data';
                
                console.error('Load error:', error);
                showToast('errorToast', '❌ Error: ' + error.message);
            }
        });
    });

    console.log('✅ Spreadsheet script loaded');

})();
</script>
