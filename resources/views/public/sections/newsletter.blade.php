<section class="container mt-10">
    <div class="relative overflow-hidden rounded-2xl bg-brand px-6 py-10 text-white md:px-12">
        <div class="absolute -right-10 -top-10 h-48 w-48 rounded-full bg-white/10"></div>
        <div class="absolute -bottom-16 right-32 h-40 w-40 rounded-full bg-teal/40"></div>
        <div class="relative grid items-center gap-6 md:grid-cols-2">
            <div>
                <h2 class="text-2xl font-bold md:text-3xl">{{ tr_field($section, 'title') ?: t('শিক্ষার খবর সরাসরি ইনবক্সে', 'Education news in your inbox') }}</h2>
                <p class="mt-2 text-white/80">{{ t('পরীক্ষা, ফলাফল, ভর্তি ও বৃত্তির গুরুত্বপূর্ণ আপডেট পেতে সাবস্ক্রাইব করুন।', 'Subscribe for important updates on exams, results, admissions and scholarships.') }}</p>
            </div>
            <form x-data="newsletter('{{ route('newsletter.subscribe') }}')" @submit.prevent="submit()" class="w-full">
                <div class="flex flex-col gap-2 sm:flex-row">
                    <label for="nl-email" class="sr-only">Email</label>
                    <input id="nl-email" type="email" x-model="email" required placeholder="{{ t('আপনার ইমেইল', 'Your email') }}" class="input min-h-[48px] flex-1 border-0 text-ink">
                    <button class="btn min-h-[48px] bg-accent text-white hover:bg-red-700">{{ t('সাবস্ক্রাইব', 'Subscribe') }}</button>
                </div>
                <p x-show="message" x-text="message" x-cloak class="mt-2 text-sm" role="status"></p>
            </form>
        </div>
    </div>
</section>
