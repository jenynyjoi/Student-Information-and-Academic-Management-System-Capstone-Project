@php
    $c = config('mmsc_site.contact');
    $mapEmbed = 'https://www.google.com/maps?q=' . urlencode($c['map_query']) . '&output=embed';
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($c['map_query']);
    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-mmsc-orange';
    $topics = ['Admissions & enrollment', 'Scholarships & financial assistance', 'Requirements & documents', 'Student portal help', 'Other'];

    $field = 'mt-1.5 block w-full border border-[#c7d4e3] bg-white px-4 py-3 text-sm text-[#1c2530] placeholder:text-slate-400 focus:border-mmsc-blue focus:outline-none focus:ring-2 focus:ring-mmsc-blue/30 dark:border-white/20 dark:bg-[#0A2540] dark:text-white';
    $label = 'block text-sm font-semibold text-[#0D2530] dark:text-slate-200';

    $cards = [
        ['title' => 'Visit Us', 'icon' => 'M12 21s-7-6.2-7-11a7 7 0 1114 0c0 4.8-7 11-7 11z M12 12a2.5 2.5 0 100-5 2.5 2.5 0 000 5z', 'lines' => $c['address'], 'href' => $mapsUrl, 'cta' => 'Get directions'],
        ['title' => 'Call Us', 'icon' => 'M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z', 'lines' => [$c['phone']], 'href' => $c['phone_href'], 'cta' => 'Call now'],
        ['title' => 'Email Us', 'icon' => 'M3 7a2 2 0 012-2h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7z M3 7l9 6 9-6', 'lines' => [$c['email']], 'href' => 'mailto:' . $c['email'], 'cta' => 'Send an email'],
    ];

    if (! empty($c['social']['facebook'])) {
        $cards[] = ['title' => 'Facebook', 'icon' => 'M13.5 21v-8h2.7l.4-3.2h-3.1V7.7c0-.9.3-1.6 1.6-1.6h1.7V3.2C16.5 3.1 15.4 3 14.2 3c-2.6 0-4.4 1.6-4.4 4.5v2.3H7v3.2h2.8V21h3.7z', 'lines' => ['Message or follow our official page'], 'href' => $c['social']['facebook'], 'cta' => 'Visit our page'];
    }
@endphp
<x-site-page title="Contact Us — My Messiah School of Cavite" heading="Contact Us" eyebrow="Get in touch" current="contact" image="img6-ms0h608q-ummb.jpg" description="Contact My Messiah School of Cavite — phone, email, Facebook, address, and a message form for admissions and enrollment questions." :crumbs="[['Contact']]">
        {{-- INFO CARDS --}}
        <section aria-label="Ways to reach us" class="relative z-10 px-4 sm:px-6">
            <ul class="mx-auto -mt-10 grid max-w-6xl grid-cols-1 gap-px bg-white/20 shadow-2xl {{ count($cards) > 3 ? 'md:grid-cols-2 lg:grid-cols-4' : 'md:grid-cols-3' }}">
                @foreach ($cards as $card)
                    <li class="bg-white p-7 dark:bg-[#123A63]">
                        <span class="flex h-12 w-12 items-center justify-center bg-mmsc-orange text-white">
                            <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="{{ $card['icon'] }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <h2 class="mt-4 font-serif text-xl font-bold text-mmsc-blue dark:text-white">{{ $card['title'] }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-[#5b6675] dark:text-slate-300">
                            @foreach ($card['lines'] as $line)<span class="block break-words">{{ $line }}</span>@endforeach
                        </p>
                        <a href="{{ $card['href'] }}" @if (str_starts_with($card['href'], 'http')) target="_blank" rel="noopener noreferrer" @endif
                           class="mt-4 inline-block text-sm font-bold text-mmsc-blue hover:underline dark:text-mmsc-sky {{ $focus }}">{{ $card['cta'] }} →</a>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- FORM + MAP --}}
        <section aria-labelledby="form-title" class="bg-white px-4 py-14 sm:px-6 sm:py-20 dark:bg-[#0A2540]">
            <div class="mx-auto grid max-w-6xl grid-cols-1 gap-10 lg:grid-cols-2 lg:gap-14">
                <div>
                    <h2 id="form-title" class="font-serif text-2xl font-extrabold text-mmsc-blue dark:text-white sm:text-[30px]">Send Us a Message</h2>
                    <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>
                    <p class="mt-4 text-sm leading-relaxed text-[#5b6675] dark:text-slate-300">Ask about admission, requirements, or scholarships. Fields marked <span class="text-red-600" aria-hidden="true">*</span><span class="sr-only">with an asterisk</span> are required.</p>

                    @if (session('contact_sent'))
                        <div role="status" class="mt-6 border-l-4 border-green-600 bg-green-50 p-4 text-sm text-green-900 dark:bg-green-900/30 dark:text-green-100">
                            <strong class="block">Thank you — your message was sent.</strong>
                            Our admissions team will reply to the email you provided.
                        </div>
                    @endif

                    @if (session('contact_failed'))
                        <div role="alert" class="mt-6 border-l-4 border-red-600 bg-red-50 p-4 text-sm text-red-900 dark:bg-red-900/30 dark:text-red-100">
                            We couldn't send your message right now. Please try again, or contact us at {{ $c['phone'] }}.
                        </div>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="mt-6 border-l-4 border-red-600 bg-red-50 p-4 text-sm text-red-900 dark:bg-red-900/30 dark:text-red-100">
                            <strong class="block">Please fix the following:</strong>
                            <ul class="mt-1 list-disc pl-5">
                                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('site.contact.send') }}" class="mt-6 space-y-5" novalidate
                          x-data="{ sending: false }" @submit="sending = true">
                        @csrf

                        {{-- Honeypot: invisible to people, tempting to bots --}}
                        <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
                            <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>

                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <label for="name" class="{{ $label }}">Full name <span class="text-red-600" aria-hidden="true">*</span></label>
                                <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" maxlength="120"
                                       @error('name') aria-invalid="true" aria-describedby="name-error" @enderror class="{{ $field }}">
                                @error('name')<p id="name-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="email" class="{{ $label }}">Email <span class="text-red-600" aria-hidden="true">*</span></label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" maxlength="160"
                                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror class="{{ $field }}">
                                @error('email')<p id="email-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div>
                                <label for="phone" class="{{ $label }}">Mobile number <span class="font-normal text-slate-500">(optional)</span></label>
                                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" maxlength="30" placeholder="09XX XXX XXXX"
                                       @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror class="{{ $field }}">
                                @error('phone')<p id="phone-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="topic" class="{{ $label }}">Topic <span class="text-red-600" aria-hidden="true">*</span></label>
                                <select id="topic" name="topic" required @error('topic') aria-invalid="true" aria-describedby="topic-error" @enderror class="{{ $field }}">
                                    <option value="" disabled @selected(! old('topic'))>Choose a topic</option>
                                    @foreach ($topics as $t)
                                        <option value="{{ $t }}" @selected(old('topic') === $t)>{{ $t }}</option>
                                    @endforeach
                                </select>
                                @error('topic')<p id="topic-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div>
                            <label for="message" class="{{ $label }}">Message <span class="text-red-600" aria-hidden="true">*</span></label>
                            <textarea id="message" name="message" rows="6" required minlength="10" maxlength="3000"
                                      @error('message') aria-invalid="true" aria-describedby="message-error" @enderror class="{{ $field }}">{{ old('message') }}</textarea>
                            @error('message')<p id="message-error" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <p class="text-xs leading-relaxed text-slate-500 dark:text-slate-400">By sending this form you agree that MMSC may use your details only to reply to your inquiry, in line with the Data Privacy Act of 2012.</p>

                        <button type="submit" :disabled="sending" class="bg-mmsc-orange px-8 py-3.5 text-sm font-bold uppercase tracking-wider text-white shadow-md transition-colors hover:bg-amber-600 disabled:cursor-not-allowed disabled:opacity-60 {{ $focus }}">
                            <span x-show="!sending">Send Message</span>
                            <span x-show="sending" x-cloak>Sending…</span>
                        </button>
                    </form>
                </div>

                <div class="flex flex-col">
                    <h2 class="font-serif text-2xl font-extrabold text-mmsc-blue dark:text-white sm:text-[30px]">Find Us</h2>
                    <span class="mt-4 block h-[3px] w-14 bg-mmsc-orange"></span>
                    <div class="mt-6 min-h-[320px] flex-1 border-t-4 border-mmsc-orange bg-white shadow-lg dark:bg-[#123A63]">
                        <iframe title="Map showing the location of My Messiah School of Cavite" src="{{ $mapEmbed }}" class="h-full min-h-[320px] w-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                    </div>
                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="mt-4 inline-block self-start text-sm font-bold text-mmsc-blue hover:underline dark:text-mmsc-sky {{ $focus }}">Open in Google Maps →<span class="sr-only"> (opens in a new tab)</span></a>
                    @if ($c['hours'])
                        <p class="mt-3 text-sm text-[#5b6675] dark:text-slate-300"><span class="font-semibold">Office hours:</span> {{ $c['hours'] }}</p>
                    @endif
                </div>
            </div>
        </section>
    
</x-site-page>