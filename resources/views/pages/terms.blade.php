@extends('layouts.public')

@section('title', $pageTitle)

@section('content')
<section class="tour-hero">
    <div class="container">
        <h1><i class="fas fa-file-contract me-2"></i>Terms of Service</h1>
        <p>Last updated: {{ now()->format('F Y') }}</p>
    </div>
</section>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="tour-card">
                <p>These Terms of Service ("Terms") govern your use of CashFlow Circle. By creating an account or using the app, you agree to these Terms.</p>

                <h5>1. Eligibility</h5>
                <p>You must be at least 18 years old and legally able to enter into financial agreements under Nigerian law. You must provide accurate registration information.</p>

                <h5>2. How the Service Works</h5>
                <ul>
                    <li>CashFlow Circle is a platform for organising savings circles (ajo/esusu). We provide wallets, automated contribution scheduling, ledgers, and payout tracking.</li>
                    <li>Administrators create circles, add or approve members, review funding requests, and process withdrawals to bank accounts.</li>
                    <li>Your wallet balance represents funds held for you within the platform's system.</li>
                </ul>

                <h5>3. Your Responsibilities</h5>
                <ul>
                    <li>Maintain sufficient wallet balance before your circle's deduction dates.</li>
                    <li>Provide a bank account in your own name for withdrawals.</li>
                    <li>Keep your login credentials secure — you are responsible for activity on your account.</li>
                    <li>Do not use the platform for fraud, money laundering, or any unlawful purpose.</li>
                </ul>

                <h5>4. Contributions, Defaults &amp; Penalties</h5>
                <p>By joining a circle you commit to contributing the circle's amount every cycle until the circle completes. Missed contributions attract the penalty configured for that circle, and repeated defaults may result in removal from the circle as described in its rules.</p>

                <h5>5. Payouts &amp; Locked Funds</h5>
                <p>Payouts follow each circle's position order. Funds received within an active circle remain locked until that circle completes all cycles; locked funds cannot be withdrawn early.</p>

                <h5>6. Withdrawals</h5>
                <p>Withdrawal requests are reviewed by administrators before payment. We may reject a request that fails verification or appears fraudulent, in which case the held amount is returned to your wallet. Applicable fees are displayed before you confirm any request.</p>

                <h5>7. Fees</h5>
                <p>Joining and saving are free. Withdrawal fees (if any) and circle penalties are disclosed in-app before they apply.</p>

                <h5>8. Limitation of Liability</h5>
                <p>The platform is provided "as is". To the maximum extent permitted by law, we are not liable for indirect or consequential losses, or for losses arising from a member's breach of their circle obligations. Our total liability for direct losses is limited to the balance held in your wallet at the time the loss occurred.</p>

                <h5>9. Suspension &amp; Termination</h5>
                <p>We may suspend or close accounts that violate these Terms, attempt fraud, or abuse the platform. You may stop using the service at any time; funds in your available balance will be returned via withdrawal after standard verification.</p>

                <h5>10. Changes to These Terms</h5>
                <p>We may revise these Terms. Material changes will be announced in the app, and continued use constitutes acceptance.</p>

                <h5>11. Contact</h5>
                <p class="mb-0">Questions about these Terms? Reach us via the <a href="{{ route('contact') }}">Contact page</a>.</p>
            </div>
        </div>
    </div>
</div>
@endsection
