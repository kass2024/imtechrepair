# Gemini shopping assistant

Open **Shop chat** in the storefront. The assistant uses examples and instructions in `app/Services/StoreChat.php` and searches the current catalogue before asking Gemini. When a shopper asks for a laptop, the candidate list is restricted to laptops. The search also supports follow-up budgets in rand and requests for in-stock products. Prices, variants, availability and product links come from the published catalogue. Store information comes from public settings, delivery options and active services.

The assistant sends recent conversation text and selected public facts to Google. The application saves submitted messages and replies in the shop database as they happen. Customers can reopen their current conversation from another page in the same browser session. **New conversation** starts a fresh session context and keeps the previous transcript in the inbox. Chats from before the transcript feature were held in the browser tab.

## Review conversations

Open **Admin → Customers & support → Shop chats**. Team members with the Messages permission can search customer messages and replies, open a transcript, and mark it reviewed. A new customer message moves the conversation back to New. The chat shows a notice about storage and AI processing before submission. Contact details, payment-like numbers and order or booking references detected by validation are rejected before processing or storage. Customer sessions can only load their own current chat.

## Configure on the host

Run `php artisan migrate --force` during deployment and refresh the app caches. Put these values in the private E-commerce environment file. The local workspace uses the existing Gemini key. Use an approved key in each environment.

```dotenv
STORE_CHAT_ENABLED=true
GEMINI_API_KEY=
GEMINI_MODEL=gemini-3.5-flash-lite
STORE_CHAT_DAILY_LIMIT=300
```

Run `php artisan config:cache` after modifying settings. Test a laptop request, an in-stock request and a booking question from the public site, then confirm the transcript is visible to staff. The application can use public catalogue and service information as a fallback when Gemini is unavailable. The API limits requests per visitor and caps the number sent to the provider. [Gemini structured output](https://ai.google.dev/gemini-api/docs/structured-output)

Shop database backups include the saved transcripts. Keep the database and backups private. Review the data handling of the key's service tier as part of publishing the store's privacy notice. [Gemini API terms](https://aistudio.google.com/docs/terms)
