@php($bn = app()->getLocale() === 'bn')
<div class="ei-fb-guide" style="font-size:.88rem;line-height:1.75;color:#334155">
@if ($bn)
    <ol style="list-style:decimal;padding-left:1.25rem;margin:0">
        <li><a href="https://developers.facebook.com/apps" target="_blank" rel="noopener" style="color:#1B7A3A;font-weight:600">developers.facebook.com/apps</a> এ পেজের অ্যাডমিন অ্যাকাউন্ট দিয়ে লগইন করুন → <b>Create App</b> → টাইপ <b>Business</b> → নাম দিন (যেমন “Education Insight Importer”)।</li>
        <li><b>Tools → Graph API Explorer</b> খুলুন → ডানে আপনার অ্যাপটি বেছে নিন → <b>Permissions</b> এ যোগ করুন: <code>pages_show_list</code>, <code>pages_read_engagement</code>, <code>pages_read_user_content</code> → <b>Generate Access Token</b> চাপুন এবং আপনার পেজটি অনুমতি দিন।</li>
        <li>টোকেনটি কপি করে <b>Tools → Access Token Debugger</b> এ পেস্ট করুন → নিচে <b>Extend Access Token</b> চাপুন → নতুন (দীর্ঘমেয়াদি) টোকেনটি কপি করুন।</li>
        <li>আবার Graph API Explorer এ ওই দীর্ঘমেয়াদি টোকেন বসিয়ে <code>me/accounts</code> চালান → আপনার পেজের <code>id</code> ও <code>access_token</code> কপি করুন। এই পেজ টোকেনের মেয়াদ শেষ হয় না।</li>
        <li>সার্ভারের <code>.env</code> ফাইলে লিখুন:<br>
            <code>FACEBOOK_PAGE_ID=পেজের id</code><br>
            <code>FACEBOOK_PAGE_TOKEN=পেজের access_token</code><br>
            তারপর <code>php artisan config:cache</code> চালান।</li>
        <li>এখানে “সংযুক্ত” দেখালে <b>সংবাদ → ফেসবুক থেকে আনুন</b> বোতাম দিয়ে পোস্ট আনুন।</li>
    </ol>
    <p style="margin-top:.6rem;color:#64748B">টোকেনটি পাসওয়ার্ডের মতো গোপন রাখুন। ফেসবুক পাসওয়ার্ড বদলালে বা অ্যাপের অনুমতি সরালে টোকেন বাতিল হয় — তখন ধাপ ২–৫ আবার করুন। শুধু লেখাসহ পোস্ট আনা হয়; প্রথম লাইন শিরোনাম হয়, ছবি প্রধান ছবি হয়।</p>
@else
    <ol style="list-style:decimal;padding-left:1.25rem;margin:0">
        <li>Sign in at <a href="https://developers.facebook.com/apps" target="_blank" rel="noopener" style="color:#1B7A3A;font-weight:600">developers.facebook.com/apps</a> with the page admin's account → <b>Create App</b> → type <b>Business</b> → name it (e.g. “Education Insight Importer”).</li>
        <li>Open <b>Tools → Graph API Explorer</b> → pick your app → under <b>Permissions</b> add <code>pages_show_list</code>, <code>pages_read_engagement</code>, <code>pages_read_user_content</code> → <b>Generate Access Token</b> and allow your page.</li>
        <li>Paste that token into <b>Tools → Access Token Debugger</b> → click <b>Extend Access Token</b> → copy the new long-lived token.</li>
        <li>Back in Graph API Explorer, use the long-lived token and run <code>me/accounts</code> → copy your page's <code>id</code> and <code>access_token</code>. This page token does not expire.</li>
        <li>In the server's <code>.env</code> file set:<br>
            <code>FACEBOOK_PAGE_ID=the page id</code><br>
            <code>FACEBOOK_PAGE_TOKEN=the page access_token</code><br>
            then run <code>php artisan config:cache</code>.</li>
        <li>When this tab shows “Connected”, use <b>News → Import from Facebook</b>.</li>
    </ol>
    <p style="margin-top:.6rem;color:#64748B">Keep the token secret like a password. Changing the Facebook password or removing the app's permission invalidates it — repeat steps 2–5. Only posts with text are imported: the first line becomes the headline and the photo becomes the featured image.</p>
@endif
</div>
