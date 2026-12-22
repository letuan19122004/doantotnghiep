(function () {
    const toggleBtn = document.getElementById('chat-toggle-btn');
    const closeBtn = document.getElementById('chat-close-btn');
    const chatBox = document.getElementById('chat-box');
    const messagesEl = document.getElementById('chat-messages');
    const input = document.getElementById('chat-input');
    const sendBtn = document.getElementById('chat-send-btn');

    if (!toggleBtn || !closeBtn || !chatBox || !messagesEl || !input || !sendBtn) return;

    let sessionId = localStorage.getItem('spa_chat_session');
    if (!sessionId) {
        sessionId = 'sess_' + Date.now() + '_' + Math.random().toString(36).slice(2);
        localStorage.setItem('spa_chat_session', sessionId);
    }

    let greeted = false;

    function isMobileSheet() {
        return window.innerWidth <= 640;
    }

    function syncChatViewport() {
        if (chatBox.classList.contains('hidden')) {
            chatBox.style.height = '';
            chatBox.style.top = '';
            return;
        }
        if (isMobileSheet() && window.visualViewport) {
            chatBox.style.height = window.visualViewport.height + 'px';
            chatBox.style.top = window.visualViewport.offsetTop + 'px';
            messagesEl.scrollTop = messagesEl.scrollHeight;
        } else {
            chatBox.style.height = '';
            chatBox.style.top = '';
        }
    }

    function setChatOpen(open) {
        chatBox.classList.toggle('hidden', !open);
        toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.classList.toggle('chat-open', open && isMobileSheet());

        if (open) {
            if (!greeted) {
                appendMessage('ai', 'Xin chào. Tôi là concierge AI của Lotus Spa. Bạn muốn hỏi liệu trình, giá, chuyên viên hay khung giờ trống — cứ nhắn tôi.');
                greeted = true;
            }
            syncChatViewport();
            messagesEl.scrollTop = messagesEl.scrollHeight;
        } else {
            chatBox.style.height = '';
            chatBox.style.top = '';
        }
    }

    toggleBtn.addEventListener('click', () => {
        setChatOpen(chatBox.classList.contains('hidden'));
    });
    closeBtn.addEventListener('click', () => setChatOpen(false));

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !chatBox.classList.contains('hidden')) {
            setChatOpen(false);
        }
    });

    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', syncChatViewport);
        window.visualViewport.addEventListener('scroll', syncChatViewport);
    }
    window.addEventListener('resize', () => {
        if (!chatBox.classList.contains('hidden')) {
            document.body.classList.toggle('chat-open', isMobileSheet());
            syncChatViewport();
        }
    });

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
