# Gemini shopping assistant

The chat opens from **Shop chat** in the storefront. It answers questions about published products and IT support, and it can link to matching catalog entries. The application sends only the conversation text and selected public storefront facts to Google's Gemini API. It does not connect the model to orders, accounts, payments, the admin dashboard or the MIS database. The browser keeps recent turns in memory while the page is open. The app logs provider failures without logging the chat text, upstream response body or credential.

## Configure on the host

Put these values in the private E-commerce environment file. Use an approved Gemini API key restricted to the service. The local workspace reuses the existing Gemini key from the MIS private environment as requested. Each hosting environment needs its own private configuration because the deployable archive excludes secrets.

```dotenv
STORE_CHAT_ENABLED=true
GEMINI_API_KEY=
GEMINI_MODEL=gemini-3.5-flash-lite
STORE_CHAT_DAILY_LIMIT=300
```

Run `php artisan config:cache` after changing the private environment. Test a catalog question and an IT support question from the public site. When the key or provider is unavailable, the interface provides a contact link. The API also limits requests per IP and caps total requests per 24-hour window. If the project shares a key with MIS, monitor usage across both applications. [Gemini API authentication](https://aistudio.google.com/docs/api-key) · [Model reference](https://aistudio.google.com/docs/models/gemini-3.5-flash-lite)

Review Google's handling of data for the key's service tier and update the store's published privacy notice before making chat available publicly. The interface asks users to keep personal and financial details out of messages. [Gemini API terms](https://aistudio.google.com/docs/terms)
