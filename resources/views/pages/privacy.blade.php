@extends('layouts.public')

@section('title', $pageTitle)

@section('content')
<section class="tour-hero">
    <div class="container">
        <h1><i class="fas fa-lock me-2"></i>Privacy Policy</h1>
        <p>Last updated: {{ now()->format('F Y') }}</p>
    </div>
</section>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="tour-card">
                <p>This Privacy Policy explains how CashFlow Circle ("we", "us", "our") collects, uses, and protects your information when you use our application and services. By using CashFlow Circle, you agree to the practices described here.</p>

                <h5>1. Information We Collect</h5>
                <ul>
                    <li><strong>Account details:</strong> your name, email address, username, phone number, and password (stored only as a secure hash).</li>
                    <li><strong>Bank details:</strong> the bank account name, number, and bank you provide for withdrawals.</li>
                    <li><strong>Transaction data:</strong> wallet funding requests, contributions, payouts, penalties, withdrawals, and savings activity.</li>
                    <li><strong>Device data:</strong> push notification tokens and basic device information needed to deliver app notifications.</li>
                </ul>

                <h5>2. How We Use Your Information</h5>
                <ul>
                    <li>To operate your wallet, process contributions, payouts, and withdrawal requests.</li>
                    <li>To verify funding transfers and prevent fraud or unauthorised access.</li>
                    <li>To send you service notifications — contribution reminders, payout alerts, and request status updates.</li>
                    <li>To maintain circle ledgers visible to members of that circle.</li>
                </ul>

                <h5>3. What We Do NOT Do</h5>
                <ul>
                    <li>We do not sell your personal information to anyone.</li>
                    <li>We do not share your bank account details with other members.</li>
                    <li>We do not store your bank login credentials or BVN on our servers in readable form.</li>
                </ul>

                <h5>4. Data Sharing</h5>
                <p>Your information is shared only with: (a) circle members, who can see ledger entries for their own circle; (b) administrators, who review funding and withdrawal requests; and (c) service providers strictly necessary to operate the service, such as our email delivery provider.</p>

                <h5>5. Data Retention &amp; Security</h5>
                <p>We keep your data only as long as your account is active or as required for financial record-keeping. We apply industry-standard safeguards including encrypted connections (HTTPS), hashed passwords, and access controls.</p>

                <h5>6. Your Rights</h5>
                <ul>
                    <li>Request a copy of the personal data we hold about you.</li>
                    <li>Request correction of inaccurate information.</li>
                    <li>Request account closure and deletion of personal data, subject to legal record-keeping requirements.</li>
                </ul>
                <p>To exercise any right, contact us via the <a href="{{ route('contact') }}">Contact page</a>.</p>

                <h5>7. Changes to This Policy</h5>
                <p>We may update this policy from time to time. Material changes will be announced in the app. Continued use after an update means you accept the revised policy.</p>

                <h5>8. Contact</h5>
                <p class="mb-0">Questions about this policy? Reach us at <a href="mailto:support@cashflow.oyinoost.com.ng">support@cashflow.oyinoost.com.ng</a>.</p>
            </div>
        </div>
    </div>
</div>
@endsection
