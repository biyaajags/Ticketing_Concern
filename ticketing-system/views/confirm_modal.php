<!-- Reusable Confirmation Modal -->
<div id="confirmOverlay" class="confirm-overlay" onclick="hideConfirmPrompt()"></div>
<div id="confirmPrompt" class="confirm-prompt">
    <div class="confirm-header">
        <div class="confirm-icon-box">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" id="confirmIcon"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
        </div>
        <h3 id="confirmTitle">Confirmation</h3>
    </div>
    <div class="confirm-body">
        <p id="confirmMessage">Are you sure?</p>
    </div>
    <div class="confirm-actions">
        <button class="confirm-btn-cancel" onclick="hideConfirmPrompt()">Cancel</button>
        <button id="confirmOkBtn" class="confirm-btn-ok">OK</button>
    </div>
</div>

<script>
let confirmCallback = null;

function showConfirm(message, callback, type = 'primary', heavyBlur = false) {
    const overlay = document.getElementById('confirmOverlay');
    const prompt = document.getElementById('confirmPrompt');
    const okBtn = document.getElementById('confirmOkBtn');
    const cancelBtn = document.querySelector('.confirm-btn-cancel');
    const title = document.getElementById('confirmTitle');
    const icon = document.getElementById('confirmIcon');
    
    cancelBtn.style.display = 'block'; // Ensure cancel is visible
    title.innerText = 'Confirmation Required';
    prompt.className = 'confirm-prompt ' + type;
    
    // Set Icon based on type
    if (type === 'danger') {
        icon.innerHTML = '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line>';
    } else {
        icon.innerHTML = '<circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line>';
    }
    
    document.getElementById('confirmMessage').innerHTML = message.replace(/\n/g, '<br>');
    
    // Set Blur level
    if (heavyBlur) {
        overlay.classList.add('heavy-blur');
    } else {
        overlay.classList.remove('heavy-blur');
    }
    
    // Set Button Color
    okBtn.classList.remove('btn-danger', 'btn-success');
    if (type === 'danger') {
        okBtn.classList.add('btn-danger');
    } else if (type === 'success' || type === 'green') {
        okBtn.classList.add('btn-success');
    }
    
    overlay.style.display = 'block';
    prompt.style.display = 'block';
    confirmCallback = callback;
}

function showAlert(message, type = 'success') {
    const overlay = document.getElementById('confirmOverlay');
    const prompt = document.getElementById('confirmPrompt');
    const okBtn = document.getElementById('confirmOkBtn');
    const cancelBtn = document.querySelector('.confirm-btn-cancel');
    const title = document.getElementById('confirmTitle');
    const icon = document.getElementById('confirmIcon');
    
    title.innerText = type === 'danger' ? 'Error' : 'Notification';
    prompt.className = 'confirm-prompt ' + type;
    
    // Set Icon
    if (type === 'danger') {
        icon.innerHTML = '<circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line>';
    } else {
        icon.innerHTML = '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline>';
    }
    
    document.getElementById('confirmMessage').innerHTML = message.replace(/\n/g, '<br>');
    
    cancelBtn.style.display = 'none'; // Hide cancel for alerts
    overlay.classList.remove('heavy-blur');
    
    okBtn.classList.remove('btn-danger');
    if (type === 'danger') okBtn.classList.add('btn-danger');
    
    overlay.style.display = 'block';
    prompt.style.display = 'block';
    
    confirmCallback = null;
}

function hideConfirmPrompt() {
    document.getElementById('confirmOverlay').style.display = 'none';
    document.getElementById('confirmPrompt').style.display = 'none';
    document.querySelector('.confirm-btn-cancel').style.display = 'block'; // Restore cancel
}

document.getElementById('confirmOkBtn').onclick = function() {
    if (confirmCallback) confirmCallback();
    hideConfirmPrompt();
};

// Global intercept for logout (Heavy Blur + Primary Button)
function showLogoutPrompt(e) {
    e.preventDefault();
    showConfirm("Logout from status?", function() {
        window.location.href = "../public/logout.php";
    }, 'primary', true);
}
</script>
