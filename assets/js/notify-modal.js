function ensureNotifyModal() {
    if (document.getElementById('notifyModal')) {
        return;
    }

    const modal = document.createElement('div');
    modal.className = 'modal notice-modal';
    modal.id = 'notifyModal';
    modal.innerHTML = `
        <div class="modal-card notice-card">
            <h3 id="notifyTitle">Notice</h3>
            <p id="notifyMessage" class="notice-message"></p>
            <div style="display:flex;justify-content:flex-end;gap:10px;">
                <button class="btn btn-primary" id="notifyOk">OK</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);

    const close = () => modal.classList.remove('active');
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            close();
        }
    });
    modal.querySelector('#notifyOk').addEventListener('click', close);
    window.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
        }
    });
}

function ensurePromptModal() {
    if (document.getElementById('promptModal')) {
        return;
    }

    const modal = document.createElement('div');
    modal.className = 'modal notice-modal';
    modal.id = 'promptModal';
    modal.innerHTML = `
        <div class="modal-card notice-card">
            <h3 id="promptTitle">Enter Value</h3>
            <p id="promptMessage" class="notice-message"></p>
            <input id="promptInput" class="notice-input" type="number" min="1" step="1" value="1">
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:18px;">
                <button class="btn btn-ghost" id="promptCancel">Cancel</button>
                <button class="btn btn-primary" id="promptOk">OK</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
}

function ensureConfirmModal() {
    if (document.getElementById('confirmModal')) {
        return;
    }

    const modal = document.createElement('div');
    modal.className = 'modal notice-modal';
    modal.id = 'confirmModal';
    modal.innerHTML = `
        <div class="modal-card notice-card">
            <h3 id="confirmTitle">Confirm Action</h3>
            <p id="confirmMessage" class="notice-message"></p>
            <div style="display:flex;justify-content:flex-end;gap:10px;">
                <button class="btn btn-ghost" id="confirmCancel">Cancel</button>
                <button class="btn btn-primary" id="confirmOk">Confirm</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
}

window.showAppMessage = function showAppMessage(message, title = 'Notice') {
    ensureNotifyModal();
    document.getElementById('notifyTitle').textContent = title;
    document.getElementById('notifyMessage').textContent = message;
    document.getElementById('notifyModal').classList.add('active');
};

window.showAppPrompt = function showAppPrompt(message, title = 'Enter Quantity', defaultValue = '1') {
    ensurePromptModal();
    const modal = document.getElementById('promptModal');
    const titleNode = document.getElementById('promptTitle');
    const messageNode = document.getElementById('promptMessage');
    const input = document.getElementById('promptInput');
    const okButton = document.getElementById('promptOk');
    const cancelButton = document.getElementById('promptCancel');

    titleNode.textContent = title;
    messageNode.textContent = message;
    input.value = defaultValue;
    modal.classList.add('active');
    input.focus();
    input.select();

    return new Promise((resolve) => {
        const close = (value) => {
            modal.classList.remove('active');
            okButton.removeEventListener('click', handleOk);
            cancelButton.removeEventListener('click', handleCancel);
            input.removeEventListener('keydown', handleKeydown);
            modal.removeEventListener('click', handleBackdrop);
            window.removeEventListener('keydown', handleEscape);
            resolve(value);
        };

        const handleOk = () => {
            close(input.value);
        };

        const handleCancel = () => {
            close(null);
        };

        const handleKeydown = (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                handleOk();
            }
        };

        const handleBackdrop = (event) => {
            if (event.target === modal) {
                handleCancel();
            }
        };

        const handleEscape = (event) => {
            if (event.key === 'Escape') {
                handleCancel();
            }
        };

        okButton.addEventListener('click', handleOk);
        cancelButton.addEventListener('click', handleCancel);
        input.addEventListener('keydown', handleKeydown);
        modal.addEventListener('click', handleBackdrop);
        window.addEventListener('keydown', handleEscape);
    });
};

window.showAppConfirm = function showAppConfirm(message, title = 'Confirm Action', confirmLabel = 'Confirm') {
    ensureConfirmModal();
    const modal = document.getElementById('confirmModal');
    const titleNode = document.getElementById('confirmTitle');
    const messageNode = document.getElementById('confirmMessage');
    const okButton = document.getElementById('confirmOk');
    const cancelButton = document.getElementById('confirmCancel');

    titleNode.textContent = title;
    messageNode.textContent = message;
    okButton.textContent = confirmLabel;
    modal.classList.add('active');
    okButton.focus();

    return new Promise((resolve) => {
        const close = (confirmed) => {
            modal.classList.remove('active');
            okButton.removeEventListener('click', handleOk);
            cancelButton.removeEventListener('click', handleCancel);
            modal.removeEventListener('click', handleBackdrop);
            window.removeEventListener('keydown', handleEscape);
            resolve(confirmed);
        };

        const handleOk = () => close(true);
        const handleCancel = () => close(false);
        const handleBackdrop = (event) => {
            if (event.target === modal) {
                handleCancel();
            }
        };
        const handleEscape = (event) => {
            if (event.key === 'Escape') {
                handleCancel();
            }
        };

        okButton.addEventListener('click', handleOk);
        cancelButton.addEventListener('click', handleCancel);
        modal.addEventListener('click', handleBackdrop);
        window.addEventListener('keydown', handleEscape);
    });
};

document.addEventListener('DOMContentLoaded', ensureNotifyModal);
