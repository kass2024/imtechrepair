<?php

namespace Database\Seeders;

final class PolicyDrafts
{
    public static function all(): array
    {
        return [
            'Privacy Policy' => 'We use submitted contact and address details to manage orders, support requests and customer accounts. Our hosting, email, delivery and payment providers may process the information needed for their services. The store saves shopping assistant conversations for authorized staff, and Google Gemini processes messages to provide replies. Keep personal and payment details out of the shopping assistant. [Add legal business identity, information officer and contact details, retention schedule, provider locations, rights request process and regulator information.] Marketing consent can be withdrawn through the unsubscribe link.',
            'Terms and Conditions' => 'The order review shows the items, delivery selection and final amount. Confirm the order and delivery details before placing it. Support visits depend on appointment confirmation. [Add registered business identity, contact details, stock and price error process, complaint process and reviewed consumer terms.]',
            'Return and Refund Policy' => 'Keep your order reference and submit a return request from the order page or contact the store. [Add approved return time limits, exceptions, costs, drop-off or delivery instructions, inspection procedure and refund timing.]',
            'Shipping and Delivery Policy' => 'Checkout presents delivery or collection options configured for your area and shows charges before you place an order. [Add coverage, timing, tracking details, delivery responsibility, missed delivery process and collection instructions.]',
            'Cookie Policy' => 'We use first-party cookies for session security, your cart, sign-in and store preferences. [Confirm expiry and names, then add approved information about any analytics or marketing technologies actually enabled.]',
            'Payment Policy' => 'Pay using one of the methods displayed at checkout. Online checkout takes place on the provider’s hosted payment page. Your order page shows the payment status after verification. [Add approved methods, transfer deadlines and support contact.]',
            'Warranty Policy' => 'Contact us with your order reference and a description of the fault to discuss a warranty claim. [Add approved manufacturer and store terms, claim evidence, repair and replacement procedure, and reviewed statutory rights wording.]',
            'Booking Cancellation Policy' => 'An on-site call-out fee covers technician travel. Labour and parts are quoted separately for approval. Your requested time is subject to confirmation. [Add approved service areas, fee timing, cancellation deadlines, refund rules and rescheduling process.]',
            'Frequently Asked Questions' => "How do I book help? Select a service and submit a request. We will respond to confirm availability.\nHow do I get my order? Available collection or delivery options are shown during checkout.\nHow do I check progress? Open the link in your confirmation email or sign in to your account.",
        ];
    }
}
