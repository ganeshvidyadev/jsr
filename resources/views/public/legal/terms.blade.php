@extends('public.legal.layout')

@section('title', 'Terms & Conditions')
@section('meta_description', 'Terms and Conditions for JSR Aviation Private Limited (jsraviation.co.in), covering charter brokerage scope, quotations, payments, DGCA/BCAS KYC compliance, weather & landing permissions, and cancellations.')
@section('canonical', route('terms'))
@section('badge', 'Charter & Platform Terms')
@section('heading', 'Terms & Conditions')
@section('subheading', 'JSR Aviation Private Limited (jsraviation.co.in) · Effective Date: ' . now()->format('d F Y'))

@section('content')
    <h2>1. Acceptance of Terms &amp; Platform Role</h2>
    <p>By accessing <a href="https://jsraviation.co.in">jsraviation.co.in</a>, requesting an air-distance charter estimate, or confirming a helicopter or private aircraft charter through <strong>JSR Aviation Private Limited</strong> (“JSR Aviation”, “we”, “us”), you agree to be bound by these Terms &amp; Conditions and our <a href="{{ route('privacy') }}">Privacy Policy</a>.</p>
    <p>JSR Aviation operates strictly as an independent aviation charter brokerage and booking platform connecting customers with Directorate General of Civil Aviation (DGCA) certified Non-Scheduled Operator Permit (NSOP) carriers. All flights are operated exclusively by third-party licensed NSOP aircraft operators holding valid Air Operator Certificates and airworthiness clearances.</p>

    <h2>2. Quotations, Availability &amp; Pricing</h2>
    <ul>
        <li><strong>Indicative Estimates vs. Final Quotations:</strong> Online air-distance estimates generated on the website are indicative only. Final charter pricing depends on aircraft availability, positioning/ferry flying hours, routing, travel dates, applicable taxes (GST), and airport/helipad charges.</li>
        <li><strong>Quotation Validity:</strong> Unless otherwise stated on a formal quotation revision, quotes remain valid until the specified validity deadline and are subject to aircraft remaining unbooked until payment confirmation is received.</li>
        <li><strong>Minimum Billing &amp; Surcharges:</strong> Charter billing is subject to the operating carrier’s minimum daily flying hours (typically 1–2 hours per day, or as quoted), fuel surcharges, crew halt charges, night halt charges, and airport watch-hour extension fees where applicable.</li>
        <li><strong>Airport &amp; Ground Charges:</strong> Airport handling, landing, parking, FBO/VIP lounge charges, and local surface transfers are billed as per the approved quotation or at actuals where specified.</li>
    </ul>

    <h2>3. Booking Confirmation &amp; Payment Terms</h2>
    <ul>
        <li><strong>Advance Payment:</strong> 100% advance payment (or the milestone schedule stated in your approved quotation) is required prior to flight dispatch and slot confirmation.</li>
        <li><strong>Payment Channels:</strong> Payments are accepted via authorized PCI-DSS compliant payment gateways or direct bank transfer as specified on your invoice.</li>
        <li><strong>Operational Clearance:</strong> A booking is confirmed only after payment verification and final operational confirmation from the assigned NSOP operator.</li>
    </ul>

    <h2>4. Passenger Manifest, KYC &amp; Baggage Limits</h2>
    <ul>
        <li><strong>Mandatory Passenger KYC:</strong> Accurate legal names, ages/dates of birth, gender, nationality, approximate passenger weights, and valid government-issued photo identification (Aadhaar, Passport, PAN, or Voter ID) must be submitted prior to flight departure in accordance with DGCA and Bureau of Civil Aviation Security (BCAS) rules.</li>
        <li><strong>Weight &amp; Baggage Compliance:</strong> Combined passenger weight and baggage weight must not exceed the aircraft’s certified payload and cabin/baggage limits. Soft bags are recommended for helicopter charters.</li>
        <li><strong>Prohibited Items:</strong> Carriage of hazardous materials, firearms, contraband, or unauthorized items is strictly prohibited under Indian civil aviation regulations.</li>
    </ul>

    <h2>5. Weather, ATC Clearances &amp; Landing Permissions</h2>
    <ul>
        <li><strong>Operational Feasibility:</strong> All flights are strictly subject to prevailing weather conditions, daylight Visual Flight Rules (VFR) where applicable, Air Traffic Control (ATC) slots, NOTAMs, and Pilot-in-Command safety discretion.</li>
        <li><strong>Helipad &amp; Private Site Permissions:</strong> Landings at private helipads, wedding venues, resorts, or non-airport sites require valid district administration, police, fire, and aviation authority clearances. Any statutory permission fees or site inspection costs are borne by the customer unless expressly included in the quotation.</li>
        <li><strong>Force Majeure &amp; Diversions:</strong> Neither JSR Aviation nor the operating carrier shall be liable for delays, diversions, or cancellations caused by inclement weather, VIP airspace closures, ATC restrictions, natural disasters, or technical/airworthiness contingencies.</li>
    </ul>

    <h2 id="cancellation-refund">6. Cancellations, Rescheduling &amp; Refunds</h2>
    <ul>
        <li><strong>Operator Cancellation Slabs:</strong> Customer-initiated cancellations are governed by the cancellation policy and penalty slabs specified on the approved quotation and operator terms (e.g., notice-window percentage deductions up to 100% for short-notice cancellations or no-shows).</li>
        <li><strong>Weather / Technical Cancellation:</strong> If a flight cannot be operated prior to departure due to bad weather or aircraft technical unserviceability, unutilized charter funds are refunded or credited as per the operating carrier’s policy, after deducting any non-refundable statutory/permission expenses already incurred.</li>
        <li><strong>Refund Processing:</strong> Approved refunds are processed back to the original payment method within standard banking/gateway settlement timelines.</li>
    </ul>

    <h2>7. Limitation of Liability</h2>
    <p>As a charter broker and platform intermediary, JSR Aviation coordinates aircraft sourcing, quoting, and customer communication, while operational control, flight safety, crew licensing, maintenance, and passenger hull/third-party liability insurance remain the sole responsibility of the operating NSOP carrier.</p>

    <h2>8. Privacy &amp; Data Protection</h2>
    <p>Your personal information, passenger manifests, and KYC records are handled in accordance with our <a href="{{ route('privacy') }}">Privacy Policy</a>.</p>

    <h2>9. Governing Law &amp; Contact Information</h2>
    <p>These Terms &amp; Conditions are governed by the laws of India, with courts in Gurugram / New Delhi having jurisdiction over any disputes arising under these terms.</p>
    <div class="contact-box">
        <strong>JSR Aviation Private Limited — Flight Operations &amp; Legal Desk</strong><br>
        Email: <a href="mailto:info@jsraviation.co.in">info@jsraviation.co.in</a><br>
        Phone / WhatsApp: <a href="https://wa.me/918595941674" target="_blank" rel="noopener noreferrer">+91 8595941674</a><br>
        Address: Unit No. 309, 3rd Floor, Tower-A of Eleven Bay (former SAS Tower), Support Area, Medicity, Sector-38, Gurgaon 122001, Haryana, India
    </div>
@endsection
