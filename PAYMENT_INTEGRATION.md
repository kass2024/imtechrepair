# Payment integration

## Payfast

Payfast is the South African hosted checkout candidate. Verify account eligibility, settlement and merchant-enabled payment methods with Payfast. The store presents a single Payfast option and lists additional methods only if the owner enables them. Payfast requires ZAR in this implementation. [Payfast hosted custom integration](https://payfast.io/integration/custom-integration/)

| Configuration | Value |
| --- | --- |
| `PAYFAST_ENABLED` | Set to `true` after configuring the merchant and staging callback |
| `PAYFAST_SANDBOX` | `true` for staging, `false` for live |
| `PAYFAST_MERCHANT_ID`, `PAYFAST_MERCHANT_KEY` | Copy from the matching Payfast merchant account |
| `PAYFAST_PASSPHRASE` | Set the same passphrase in Payfast and private application configuration |
| ITN address | `https://your-store.example/payments/payfast/notify` |
| Return or cancellation address | The order receipt URL, generated from the configured HTTPS store URL |

The callback checks the sender against Payfast hosts, validates the message signature, matches merchant, order and amount, and confirms the payload with Payfast's HTTPS validation endpoint. Verified callbacks update payment, fulfilment status and history transactionally. Exact duplicates produce one payment update. A second charge with a distinct Payfast reference is retained for review. A valid late payment after a reservation has been released stays linked to the cancelled order and alerts the owner. The browser return only displays the current server record. [Payfast ITN documentation](https://developers.payfast.co.za/docs/itn-instant-transaction-notification/)

### Staging verification

Use an HTTPS staging domain reachable from Payfast, the provider's own sandbox merchant credentials and a priced test product. Place an order, complete payment in the hosted UI, observe the notification and compare the Payfast reference and amount in the owner workspace. Also check abandonment, invalid or duplicate notifications, stock expiry, a late payment scenario, and the provider's refund controls. Confirm that the hosting layer preserves the direct Payfast address in `REMOTE_ADDR`; if a proxy is required, ask the host to configure trusted client-IP forwarding before enabling the gateway.

## Offline payment and reconciliation

An owner can enable payment on delivery or collection, or bank transfer with instructions. Finance staff record offline payments after checking their receipt, with an external reference. Online refunds are issued in the provider dashboard. Record completed refunds in the order, including reference, amount and reason. Use the owner order view and provider statements to reconcile exceptional or additional charges. The store does not initiate provider-side refunds.

The essential business launch targets Payfast as its single online provider. PayPal, Daraja/M-Pesa, a separate card processor and online prepayment for support bookings are outside the implemented launch flow. Booking requests quote the on-site call-out and allow the owner to record additional agreed charges.
