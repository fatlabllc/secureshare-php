/**
 * FatLab SecureShare - Client-side JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Character counter
    const secretInput = document.getElementById('secret-input');
    const charCount = document.getElementById('char-count');
    
    if (secretInput && charCount) {
        secretInput.addEventListener('input', function() {
            charCount.textContent = this.value.length.toLocaleString();
        });
    }
    
    // Form submission
    const secretForm = document.getElementById('secret-form');
    if (secretForm) {
        secretForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('create-btn');
            const originalText = submitBtn.textContent;
            const errorMsg = document.getElementById('error-message');
            const successMsg = document.getElementById('success-message');
            
            // Reset messages
            errorMsg.style.display = 'none';
            successMsg.style.display = 'none';
            
            // Disable button and show loading
            submitBtn.disabled = true;
            submitBtn.textContent = 'Creating secure link...';
            
            try {
                const formData = new FormData(this);
                const response = await fetch(this.action, {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (response.ok && data.success) {
                    // Show success message
                    document.getElementById('secret-url').value = data.url;
                    document.getElementById('expiration-time').textContent = 
                        new Date(data.expires).toLocaleString();
                    successMsg.style.display = 'block';
                    
                    // Clear the form
                    secretInput.value = '';
                    charCount.textContent = '0';
                    
                    // Scroll to success message
                    successMsg.scrollIntoView({ behavior: 'smooth', block: 'center' });
                } else {
                    // Show error
                    document.getElementById('error-text').textContent = 
                        data.error || 'An unexpected error occurred';
                    errorMsg.style.display = 'block';
                }
            } catch (error) {
                // Network or parsing error
                document.getElementById('error-text').textContent = 
                    'Failed to create secret. Please try again.';
                errorMsg.style.display = 'block';
                console.error('Error:', error);
            } finally {
                // Re-enable button
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
        });
    }
    
    // Copy to clipboard functionality
    const copyBtn = document.getElementById('copy-btn');
    if (copyBtn) {
        copyBtn.addEventListener('click', function() {
            const urlInput = document.getElementById('secret-url');
            
            // Select the text
            urlInput.select();
            urlInput.setSelectionRange(0, 99999); // For mobile devices
            
            try {
                document.execCommand('copy');
                
                // Show feedback
                const originalText = this.textContent;
                this.textContent = 'Copied!';
                this.classList.remove('btn-outline-secondary');
                this.classList.add('btn-success');
                
                // Reset after 2 seconds
                setTimeout(() => {
                    this.textContent = originalText;
                    this.classList.remove('btn-success');
                    this.classList.add('btn-outline-secondary');
                }, 2000);
            } catch (err) {
                // Fallback for older browsers
                alert('Press Ctrl+C or Cmd+C to copy');
            }
        });
    }
    
    // Auto-select URL on focus
    const urlInput = document.getElementById('secret-url');
    if (urlInput) {
        urlInput.addEventListener('focus', function() {
            this.select();
        });
    }
});