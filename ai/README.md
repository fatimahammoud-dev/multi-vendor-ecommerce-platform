# 🤖 Sigma SmartTech — AI Chatbot

## ✅ What's new in this version

| File | Update |
|------|--------|
| `config.php` | ⚠️ **Removed a hardcoded API key** that was committed in plain text (a serious security risk). Replaced with `GEMINI_API_KEY` placeholder you must set yourself. Added `AI_WIDGET_PATH` constant to control the widget's asset path from one place. |
| `openai.php` | ✅ Fixed a bug that broke the assistant entirely: the code checked for `GEMINI_API_KEY`, but it was never defined in the old `config.php`. Now properly defined. Added a **full security system prompt** (the strict rules you provided) sent with every request, so the assistant never reveals internal data, regardless of how the question is phrased. |
| `chat.php` | Simplified prompts for "order" and general questions (the system prompt now covers identity/rules), and translated fallback messages to English. |
| `security.php` | Expanded the blocked-keyword list: API keys, admin panel, config files, suppliers/partners/contracts, SQL keywords, etc. (Arabic + English). |
| `widget.php` | 🎨 **Redesigned to match your Sigma SmartTech brand** — orange header with a "Σ" brand mark, restart/close icons, a large circular "Σ" intro avatar with an AI disclaimer (similar to the Antati assistant reference you shared), pill-shaped quick-reply chips (Prices / Shipping / Track order / Other), pill input bar with a circular send button, and a "Powered by Sigma SmartTech" footer. All UI text is now in English. |
| `assets/chat.css` | Full rebuild in Sigma's orange theme (`--rd-primary` with fallbacks), smooth open/close animation, soft shadows, rounded bubbles, light-orange chips, pill input. |
| `assets/chat.js` | Added the restart button (resets the conversation back to the welcome state), quick-reply chip handling, basic reply formatting (line breaks + **bold**), all while keeping XSS escaping. |
| `services/*.php` | Translated prompts and fallback "no data" messages to English. |

---

## 🔒 Important security note
The original `config.php` contained what looked like a **real, exposed API key**. It has been removed from the code.
**You should:**
1. Revoke/rotate any key that was previously used, from your provider's dashboard, immediately.
2. Put your new Gemini key only in `config.php` on the server — never commit it to a public Git repo.

---

## 🚀 Setup steps

### 1. Add your Gemini API key in `config.php`
```php
define('GEMINI_API_KEY', 'AIza...........'); // ← your key here
```
Get one from: https://aistudio.google.com/app/apikey

### 2. Run the database table (one time only)
```sql
-- Run ai_chats_table.sql against your database
```

### 3. Set your project path in `config.php`
```php
define('AI_WIDGET_PATH', '/ecommerce/ai'); // ← change to match your project
```

### 4. Add the chatbot to any page
```php
<?php require_once '../ai/widget.php'; ?>
```
Place it right before `</body>` on any page.

> 💡 The widget automatically picks up your site's orange brand color via `rd-variables.css` (`--rd-primary`) if it's loaded on the page. If not, it falls back to Sigma's default orange (`#f97316`).

## 📁 File structure
```
ai/
├── config.php              ← Gemini API key + widget path
├── chat.php                ← Main entry point
├── openai.php              ← Talks to Gemini + security system prompt
├── router.php              ← Detects question type (Arabic + English)
├── security.php            ← Blocked-question filter (expanded)
├── save_chat.php           ← Saves conversations to the DB
├── widget.php              ← Add to pages (Sigma-branded UI, English)
├── ai_chats_table.sql      ← Database table
├── assets/
│   ├── chat.js             ← JavaScript (restart, quick replies, formatting)
│   └── chat.css             ← Sigma-branded styling (orange theme)
└── services/
    ├── product_service.php ← Product questions
    └── shipping_service.php← Shipping questions
```
