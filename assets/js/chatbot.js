(function () {
    const toggleBtn = document.getElementById('chat-toggle-btn');
    const closeBtn = document.getElementById('chat-close-btn');
    const chatBox = document.getElementById('chat-box');
    const messagesEl = document.getElementById('chat-messages');
    const input = document.getElementById('chat-input');
    const sendBtn = document.getElementById('chat-send-btn');

    let sessionId = localStorage.getItem('spa_chat_session');
    if (!sessionId) {
        sessionId = 'sess_' + Date.now() + '_' + Math.random().toString(36).slice(2);
        localStorage.setItem('spa_chat_session', sessionId);
    }

    let greeted = false;

    toggleBtn.addEventListener('click', () => {
        chatBox.classList.toggle('hidden');
        if (!greeted && !chatBox.classList.contains('hidden')) {
            appendMessage('ai', 'Xin chào. Tôi là concierge AI của Lotus Spa. Bạn muốn hỏi liệu trình, giá, chuyên viên hay khung giờ trống — cứ nhắn tôi.');
            greeted = true;
        }
    });
    closeBtn.addEventListener('click', () => chatBox.classList.add('hidden'));

    function appendMessage(sender, text) {
        const div = document.createElement('div');
        div.className = 'chat-msg ' + sender;
        div.textContent = text;
        messagesEl.appendChild(div);
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function renderReply(element, text) {
        element.replaceChildren();
        const bookingPage = new URL(window.SITE_URL_JS + '/trang/dat-lich.php', window.location.href);
        const parts = text.split(/(https?:\/\/[^\s]+)/g);
        for (const part of parts) {
            if (part.startsWith(bookingPage.href + '?')) {
                const link = document.createElement('a');
                link.href = part.replace(/\.$/, '');
                link.textContent = 'Mở form xác nhận đặt lịch';
                link.style.textDecoration = 'underline';
                element.append(link);
            } else {
                element.append(document.createTextNode(part));
            }
        }
    }

    async function sendMessage() {
        const text = input.value.trim();
        if (!text || sendBtn.disabled) return;
        sendBtn.disabled = true;
        appendMessage('user', text);
        input.value = '';

        const loadingDiv = document.createElement('div');
        loadingDiv.className = 'chat-msg ai';
        loadingDiv.textContent = 'Đang trả lời...';
        messagesEl.appendChild(loadingDiv);
        messagesEl.scrollTop = messagesEl.scrollHeight;

        try {
            const res = await fetch(window.SITE_URL_JS + '/api/chat.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    message: text,
                    session_id: sessionId,
                }),
            });
            const data = await res.json();
            renderReply(loadingDiv, data.reply || data.error || 'Xin lỗi, tôi chưa thể trả lời.');
        } catch (err) {
            loadingDiv.textContent = 'Lỗi kết nối, vui lòng thử lại sau.';
        } finally {
            sendBtn.disabled = false;
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }
    }

    sendBtn.addEventListener('click', sendMessage);
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') sendMessage();
    });
})();
