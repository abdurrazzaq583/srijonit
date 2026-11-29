@extends('layouts.admin')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Login Page Customizer</h1>
            <p class="text-gray-400 mt-1">Customize the appearance of your hotspot login page</p>
        </div>
        <a href="{{ route('admin.settings.loginPage.download') }}" class="inline-flex items-center gap-2 rounded-lg bg-green-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-green-500 transition-colors">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" /></svg>
            Download Hotspot Files
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div>
            <form action="{{ route('admin.settings.loginPage.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="space-y-6">
                    <div class="bg-gray-800 rounded-xl border border-gray-700 p-6 space-y-4">
                        <h3 class="text-lg font-semibold text-white">Content</h3>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Company Name</label>
                            <input type="text" name="company_name" value="{{ old('company_name', $settings['company_name'] ?? '') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Support Number</label>
                            <input type="text" name="support_number" value="{{ old('support_number', $settings['support_number'] ?? '') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Company Address</label>
                            <textarea name="company_address" rows="2" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">{{ old('company_address', $settings['company_address'] ?? '') }}</textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Title</label>
                            <input type="text" name="title" id="preview_title" value="{{ old('title', $loginSettings['title'] ?? 'Welcome to WiFi') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm" oninput="updatePreview()">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Subtitle</label>
                            <input type="text" name="subtitle" id="preview_subtitle" value="{{ old('subtitle', $loginSettings['subtitle'] ?? 'High Speed Internet Access') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm" oninput="updatePreview()">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Description Text</label>
                            <textarea name="text" id="preview_text" rows="2" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm" oninput="updatePreview()">{{ old('text', $loginSettings['text'] ?? '') }}</textarea>
                        </div>
                    </div>

                    <div class="bg-gray-800 rounded-xl border border-gray-700 p-6 space-y-4">
                        <h3 class="text-lg font-semibold text-white">Colors</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1">Background Color</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" name="bg_color" id="preview_bg_color" value="{{ old('bg_color', $loginSettings['bg_color'] ?? '#111827') }}" class="h-10 w-14 rounded-lg border border-gray-600 bg-gray-700 cursor-pointer" oninput="updatePreview()">
                                    <input type="text" id="preview_bg_color_text" value="{{ old('bg_color', $loginSettings['bg_color'] ?? '#111827') }}" class="flex-1 rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm font-mono" oninput="document.getElementById('preview_bg_color').value=this.value; updatePreview()">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1">Primary Color</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" name="primary_color" id="preview_primary_color" value="{{ old('primary_color', $loginSettings['primary_color'] ?? '#2563eb') }}" class="h-10 w-14 rounded-lg border border-gray-600 bg-gray-700 cursor-pointer" oninput="updatePreview()">
                                    <input type="text" id="preview_primary_color_text" value="{{ old('primary_color', $loginSettings['primary_color'] ?? '#2563eb') }}" class="flex-1 rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm font-mono" oninput="document.getElementById('preview_primary_color').value=this.value; updatePreview()">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1">Text Color</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" name="text_color" id="preview_text_color" value="{{ old('text_color', $loginSettings['text_color'] ?? '#ffffff') }}" class="h-10 w-14 rounded-lg border border-gray-600 bg-gray-700 cursor-pointer" oninput="updatePreview()">
                                    <input type="text" id="preview_text_color_text" value="{{ old('text_color', $loginSettings['text_color'] ?? '#ffffff') }}" class="flex-1 rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm font-mono" oninput="document.getElementById('preview_text_color').value=this.value; updatePreview()">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-300 mb-1">Card Background</label>
                                <div class="flex items-center gap-2">
                                    <input type="color" name="card_bg" id="preview_card_bg" value="{{ old('card_bg', $loginSettings['card_bg'] ?? '#1f2937') }}" class="h-10 w-14 rounded-lg border border-gray-600 bg-gray-700 cursor-pointer" oninput="updatePreview()">
                                    <input type="text" id="preview_card_bg_text" value="{{ old('card_bg', $loginSettings['card_bg'] ?? '#1f2937') }}" class="flex-1 rounded-lg border border-gray-600 bg-gray-700 px-3 py-2 text-white text-sm font-mono" oninput="document.getElementById('preview_card_bg').value=this.value; updatePreview()">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-gray-800 rounded-xl border border-gray-700 p-6 space-y-4">
                        <h3 class="text-lg font-semibold text-white">Media</h3>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Logo URL</label>
                            <input type="url" name="logo_url" id="preview_logo_url" value="{{ old('logo_url', $loginSettings['logo_url'] ?? '') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm" placeholder="https://example.com/logo.png" oninput="updatePreview()">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Background Image URL</label>
                            <input type="url" name="bg_image_url" id="preview_bg_image" value="{{ old('bg_image_url', $loginSettings['bg_image_url'] ?? '') }}" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm" placeholder="https://example.com/bg.jpg" oninput="updatePreview()">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Offer / Carousel Images</label>
                            @php $carousel = array_values(array_filter((array) json_decode((string) ($loginSettings['carousel_images'] ?? '[]'), true))); @endphp
                            @foreach($carousel as $img)
                                <div class="flex items-center gap-2 mt-2">
                                    <img src="{{ $img }}" alt="Carousel" class="h-14 w-20 object-cover rounded-lg border border-gray-600">
                                    <span class="flex-1 text-xs text-gray-400 break-all">{{ $img }}</span>
                                    <a href="{{ route('admin.settings.loginPage') }}" class="text-red-400 hover:text-red-300 text-sm" onclick="event.preventDefault(); document.getElementById('carousel_remove').value='{{ $img }}'; this.closest('form').submit();">✕</a>
                                </div>
                            @endforeach
                            <input type="hidden" name="carousel_remove" id="carousel_remove" value="">
                            <input type="checkbox" name="carousel_clear" value="1" id="carousel_clear" class="mr-1">
                            <label for="carousel_clear" class="text-xs text-red-400">সব ক্যারোসেল ছবি মুছুন</label>
                            <input type="file" name="carousel_images[]" multiple accept="image/*"
                                   class="mt-2 w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-sm text-gray-300 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-600 file:px-4 file:py-2 file:text-white">
                            <p class="text-xs text-gray-500 mt-1">একাধিক ছবি দিলে সেগুলো স্লাইডিং ক্যারোসেল হিসেবে দেখাবে (চেষ্টা করুন ~4:3 অথবা 16:9)।</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Company Overview Title</label>
                            <input type="text" name="overview_title" value="{{ old('overview_title', $loginSettings['overview_title'] ?? '') }}" placeholder="যেমন: আমাদের সম্পর্কে" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Company Overview Text</label>
                            <textarea name="overview_text" rows="3" placeholder="কোম্পানির সংক্ষিপ্ত পরিচিতি / সেবার বিবরণ..." class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm">{{ old('overview_text', $loginSettings['overview_text'] ?? '') }}</textarea>
                        </div>
                    </div>

                    <div class="bg-gray-800 rounded-xl border border-gray-700 p-6 space-y-4">
                        <h3 class="text-lg font-semibold text-white">Options</h3>
                        <div class="space-y-3">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="hidden" name="show_password" value="0">
                                <input type="checkbox" name="show_password" value="1" {{ old('show_password', $loginSettings['show_password'] ?? 1) ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-600 bg-gray-700 text-blue-600 focus:ring-blue-500 focus:ring-offset-gray-800">
                                <span class="text-sm text-gray-300">Show password login field</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="hidden" name="show_register" value="0">
                                <input type="checkbox" name="show_register" value="1" {{ old('show_register', $loginSettings['show_register'] ?? 1) ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-600 bg-gray-700 text-blue-600 focus:ring-blue-500 focus:ring-offset-gray-800">
                                <span class="text-sm text-gray-300">Show registration link</span>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="hidden" name="show_voucher" value="0">
                                <input type="checkbox" name="show_voucher" value="1" {{ old('show_voucher', $loginSettings['show_voucher'] ?? 1) ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-600 bg-gray-700 text-blue-600 focus:ring-blue-500 focus:ring-offset-gray-800">
                                <span class="text-sm text-gray-300">Show voucher login field</span>
                            </label>
                        </div>
                    </div>

                    <div class="bg-gray-800 rounded-xl border border-gray-700 p-6 space-y-4">
                        <h3 class="text-lg font-semibold text-white">Custom CSS</h3>
                        <textarea name="custom_css" rows="6" class="w-full rounded-lg border border-gray-600 bg-gray-700 px-3 py-2.5 text-white placeholder-gray-400 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-sm font-mono" placeholder="/* Add custom CSS here */">{{ old('custom_css', $loginSettings['custom_css'] ?? '') }}</textarea>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 transition-colors">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                            Save Changes
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <div class="lg:sticky lg:top-6 lg:self-start">
            <div class="bg-gray-800 rounded-xl border border-gray-700 p-4 mb-4">
                <h3 class="text-sm font-semibold text-gray-400 uppercase tracking-wider">Live Preview</h3>
            </div>
            <div id="loginPreview" class="rounded-xl overflow-hidden border border-gray-700" style="min-height: 500px;">
                <div class="relative flex items-center justify-center min-h-[500px] p-8" id="preview_container" style="background-color: #111827;">
                    <div class="w-full max-w-sm rounded-2xl shadow-2xl p-8" id="preview_card" style="background-color: #1f2937;">
                        <div class="text-center mb-6">
                            <img id="preview_logo_img" src="" alt="Logo" class="mx-auto h-16 w-auto mb-4 hidden" onerror="this.classList.add('hidden')">
                            <h1 id="preview_title_text" class="text-2xl font-bold" style="color: #ffffff;">Welcome to WiFi</h1>
                            <p id="preview_subtitle_text" class="text-sm mt-1" style="color: #9ca3af;">High Speed Internet Access</p>
                            <p id="preview_text_text" class="text-xs mt-2" style="color: #6b7280;"></p>
                        </div>

                        <div id="preview_password_section" class="space-y-3 mb-4">
                            <input type="text" placeholder="Username" class="w-full rounded-lg border px-3 py-2.5 text-sm bg-transparent border-gray-600 text-white" readonly>
                            <input type="password" placeholder="Password" class="w-full rounded-lg border px-3 py-2.5 text-sm bg-transparent border-gray-600 text-white" readonly>
                            <button id="preview_login_btn" class="w-full rounded-lg px-4 py-2.5 text-sm font-semibold text-white" style="background-color: #2563eb;">Login</button>
                        </div>

                        <div class="relative my-4" id="preview_divider">
                            <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-600"></div></div>
                            <div class="relative flex justify-center text-xs"><span class="px-2 bg-gray-800 text-gray-500" id="preview_card_bg_label">OR</span></div>
                        </div>

                        <div id="preview_voucher_section" class="space-y-3">
                            <input type="text" placeholder="Enter Voucher Code" class="w-full rounded-lg border px-3 py-2.5 text-sm bg-transparent border-gray-600 text-white" readonly>
                            <button class="w-full rounded-lg px-4 py-2.5 text-sm font-semibold border" style="border-color: #2563eb; color: #2563eb;">Login with Voucher</button>
                        </div>

                        <div id="preview_register_section" class="text-center mt-4">
                            <p class="text-xs text-gray-500">Don't have an account? <span style="color: #2563eb;">Register</span></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function updatePreview() {
        const title = document.getElementById('preview_title').value;
        const subtitle = document.getElementById('preview_subtitle').value;
        const text = document.getElementById('preview_text').value;
        const bgColor = document.getElementById('preview_bg_color').value;
        const primaryColor = document.getElementById('preview_primary_color').value;
        const textColor = document.getElementById('preview_text_color').value;
        const cardBg = document.getElementById('preview_card_bg').value;
        const logoUrl = document.getElementById('preview_logo_url').value;
        const bgImage = document.getElementById('preview_bg_image').value;

        document.getElementById('preview_bg_color_text').value = bgColor;
        document.getElementById('preview_primary_color_text').value = primaryColor;
        document.getElementById('preview_text_color_text').value = textColor;
        document.getElementById('preview_card_bg_text').value = cardBg;

        const container = document.getElementById('preview_container');
        container.style.backgroundColor = bgColor;
        if (bgImage) {
            container.style.backgroundImage = 'url(' + bgImage + ')';
            container.style.backgroundSize = 'cover';
            container.style.backgroundPosition = 'center';
        } else {
            container.style.backgroundImage = 'none';
        }

        const card = document.getElementById('preview_card');
        card.style.backgroundColor = cardBg;

        document.getElementById('preview_title_text').textContent = title || 'Welcome to WiFi';
        document.getElementById('preview_title_text').style.color = textColor;

        document.getElementById('preview_subtitle_text').textContent = subtitle || 'High Speed Internet Access';

        const textEl = document.getElementById('preview_text_text');
        textEl.textContent = text;
        textEl.style.display = text ? 'block' : 'none';

        document.getElementById('preview_login_btn').style.backgroundColor = primaryColor;

        const logoImg = document.getElementById('preview_logo_img');
        if (logoUrl) {
            logoImg.src = logoUrl;
            logoImg.classList.remove('hidden');
        } else {
            logoImg.classList.add('hidden');
        }
    }

    function syncColorText(colorId, textId) {
        const textEl = document.getElementById(textId);
        textEl.addEventListener('input', function() {
            const colorEl = document.getElementById(colorId);
            if (/^#[0-9A-Fa-f]{6}$/.test(this.value)) {
                colorEl.value = this.value;
                updatePreview();
            }
        });
    }

    syncColorText('preview_bg_color', 'preview_bg_color_text');
    syncColorText('preview_primary_color', 'preview_primary_color_text');
    syncColorText('preview_text_color', 'preview_text_color_text');
    syncColorText('preview_card_bg', 'preview_card_bg_text');

    updatePreview();
</script>
@endsection
