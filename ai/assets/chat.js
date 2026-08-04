// ===================================================
//  Sigma SmartTech — AI Chatbot
// ===================================================

// Resolve chat.php path relative to this script (works at any project path)
const AI_CHAT_URL = (function () {
    const scripts = document.getElementsByTagName('script');
    const src = scripts[scripts.length - 1].src;
    return src.replace('assets/chat.js', 'chat.php');
})();

const WELCOME_HTML = [
    '<div class="bot-msg">Hi there! I\'m your Sigma assistant, ready to help with products, prices, shipping and orders.</div>',
    '<div class="bot-msg">What would you like help with today?</div>'
].join('');

let isWaiting = false;

// =====================
//  Send message
// =====================
async function sendAIMessage(presetText) {
    if (isWaiting) return;

    const input    = document.getElementById('ai-input');
    const messages = document.getElementById('ai-messages');
    const sendBtn  = document.getElementById('ai-send-btn');

    const msg = (presetText ?? input.value).trim();
    if (msg === '') return;

    // Show user message
    appendMessage(messages, 'user', escapeHtml(msg));
    input.value = '';
    autoResizeInput(input);
    hideSuggestions();

    // Waiting state
    isWaiting = true;
    sendBtn.disabled = true;
    const typingId = appendTyping(messages);

    try {
        const response = await fetch(AI_CHAT_URL, {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ message: msg })
        });

        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }

        const data = await response.json();
        removeTyping(typingId);
        const reply = data.reply ?? "Sorry, I couldn't process that. Please try again.";
        appendMessage(messages, 'bot', formatBotReply(reply));

    } catch (err) {
        removeTyping(typingId);
        appendMessage(messages, 'bot', '⚠️ Connection error. Please check your internet and try again.');
        console.error('AI Chat error:', err);
    } finally {
        isWaiting = false;
        sendBtn.disabled = false;
        input.focus();
    }
}

// =====================
//  DOM helpers
// =====================
function appendMessage(container, type, html) {
    const div = document.createElement('div');
    div.className = type === 'user' ? 'user-msg' : 'bot-msg';
    div.innerHTML = html;
    container.appendChild(div);
    scrollToBottom();
}

function appendTyping(container) {
    const id  = 'typing-' + Date.now();
    const div = document.createElement('div');
    div.className = 'bot-msg typing-indicator';
    div.id = id;
    div.innerHTML = '<span></span><span></span><span></span>';
    container.appendChild(div);
    scrollToBottom();
    return id;
}

function removeTyping(id) {
    const el = document.getElementById(id);
    if (el) el.remove();
}

function scrollToBottom() {
    const body = document.getElementById('ai-chat-body');
    if (body) body.scrollTop = body.scrollHeight;
}

// Escapes any HTML before display — protects against XSS
function escapeHtml(str) {
    return str
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

// Escapes the bot reply, then converts newlines and **bold** to simple HTML
function formatBotReply(text) {
    let safe = escapeHtml(text);
    safe = safe.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    safe = safe.replace(/\n/g, '<br>');
    return safe;
}

function autoResizeInput(input) {
    input.style.height = 'auto';
    input.style.height = Math.min(input.scrollHeight, 100) + 'px';
}

function hideSuggestions() {
    const sug = document.getElementById('ai-suggestions');
    if (sug) sug.style.display = 'none';
}

function showSuggestions() {
    const sug = document.getElementById('ai-suggestions');
    if (sug) sug.style.display = 'flex';
}

function resetConversation() {
    const messages = document.getElementById('ai-messages');
    messages.innerHTML = WELCOME_HTML;
    showSuggestions();
    scrollToBottom();
}

// =====================
//  Event setup
// =====================
document.addEventListener('DOMContentLoaded', function () {

    const chatButton  = document.getElementById('ai-chat-button');
    const chatBox     = document.getElementById('ai-chat-box');
    const closeBtn    = document.getElementById('ai-close-btn');
    const resetBtn    = document.getElementById('ai-reset-btn');
    const sendBtn     = document.getElementById('ai-send-btn');
    const input       = document.getElementById('ai-input');
    const suggestions = document.querySelectorAll('.ai-suggestion-chip');

    // Open / close chat window
    chatButton.addEventListener('click', function () {
        const isOpen = chatBox.classList.contains('open');
        chatBox.classList.toggle('open', !isOpen);
        chatButton.classList.toggle('active', !isOpen);
        if (!isOpen) input.focus();
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            chatBox.classList.remove('open');
            chatButton.classList.remove('active');
        });
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', resetConversation);
    }

    // Send on button click
    sendBtn.addEventListener('click', function () {
        sendAIMessage();
    });

    // Send on Enter (Shift+Enter = new line)
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendAIMessage();
        }
    });

    input.addEventListener('input', function () {
        autoResizeInput(this);
    });

    // Quick reply chips
    suggestions.forEach(function (chip) {
        chip.addEventListener('click', function () {
            sendAIMessage(chip.dataset.text);
        });
    });
});
