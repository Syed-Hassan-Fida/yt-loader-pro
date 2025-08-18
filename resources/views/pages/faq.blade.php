@extends('layouts.app')

@php
    use Spatie\SchemaOrg\Schema;

    // Expanded Static FAQ data
    $faqs = [
        ['question' => 'Is Y2Max free to use?', 'answer' => 'Yes, Y2Max is completely free to use. You don’t need to pay anything to download videos or audio from the site.'],
        ['question' => 'Is Y2Max safe for my PC?', 'answer' => 'Yes, Y2Max is safe. The site is free from viruses, malware, or any harmful software. You can use it with confidence to download videos without worrying about security issues.'],
        ['question' => 'Do I need to create an account to download videos?', 'answer' => 'No, you don’t need to register or create an account to download videos. Simply visit the site, paste your desired video link, and click to start downloading.'],
        ['question' => 'How do I download videos from Y2Max?', 'answer' => 'Follow these simple steps to download your video:\n1. **Step 1**: Paste the link of the video you want to download into the search box.\n2. **Step 2**: Click on the **“Start”** button to initiate the conversion process.\n3. **Step 3**: Once the video is ready, choose your preferred video/audio format and hit the **“Download”** button to get your file.'],
        ['question' => 'Can I use Y2Max on my Android device?', 'answer' => 'Yes, Y2Max is accessible from your Android device. To enhance your experience, we recommend using the **Y2Max Downloader** app for Android. You can download it directly from this [link](https://app.y2mate.com/).'],
        ['question' => 'Can I download an MP3 file from a YouTube video?', 'answer' => 'Absolutely! You can easily convert any YouTube video into an MP3 audio file.\nHere’s how:\n1. **Step 1**: Paste the YouTube link of the video you want to convert into the search box.\n2. **Step 2**: Switch to the **“Audio”** tab, then choose the audio format you want.\n3. **Step 3**: Click on the **“Download”** button to save the MP3 file to your device.'],
        ['question' => 'How can I contact Y2Max to give feedback?', 'answer' => 'We appreciate your feedback! To get in touch with us, simply send a message to our Facebook page: [m.me/y2mate.tv](https://m.me/y2mate.tv).'],
        ['question' => 'Can I download videos in 4K resolution?', 'answer' => 'Yes, you can download videos in 4K resolution, provided that the original video is available in 4K. Simply choose the highest resolution option available when downloading.'],
        ['question' => 'How do I convert a video into an audio file?', 'answer' => 'To convert a video into an audio file, follow these steps:\n1. **Step 1**: Paste the video link.\n2. **Step 2**: Switch to the **“Audio”** tab and select your desired format (MP3, M4A, etc.).\n3. **Step 3**: Click **Download** to get the audio file.'],
        ['question' => 'Is Y2Max available in other languages?', 'answer' => 'Currently, Y2Max is available in English. However, we plan to expand to other languages in the future for a better user experience. Stay tuned for updates!'],
        ['question' => 'How fast can I download a video from Y2Max?', 'answer' => 'Download speed depends on your internet connection speed, the video’s size, and the server’s current load. Generally, faster internet connections result in faster downloads.'],
        ['question' => 'Can I download subtitles with my videos?', 'answer' => 'Yes, Y2Max allows you to download videos along with subtitles if they are available for the video. Just select the subtitle option before downloading.'],
    ];

    $schema = Schema::faqPage();
    foreach ($faqs as $faq) {
        $schema->addQuestion(
            Schema::question()
                ->name($faq['question'])
                ->text($faq['answer'])
        );
    }
@endphp

@section('head')
    <script type="application/ld+json">
            {!! $schema->toScript() !!}
        </script>
@endsection

@php($meta = ['title' => 'FAQ – Y2Max Video Downloader', 'description' => 'Frequently asked questions about Y2Max, the free YouTube downloader.'])

@section('content')
    <div class="max-w-4xl mx-auto px-4 py-12">
        <h1 class="text-4xl font-extrabold text-center text-gray-800 mb-6">Frequently Asked Questions (FAQ)</h1>

        <div class="space-y-6">
            @foreach ($faqs as $faq)
                <div class="border-b-2 py-4">
                    <button
                        class="w-full text-left text-xl font-semibold text-gray-900 focus:outline-none flex justify-between items-center"
                        onclick="toggleAnswer('{{ $loop->index }}')">
                        <span>{{ $faq['question'] }}</span>
                        <span id="arrow-{{ $loop->index }}" class="transform transition-transform duration-300">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </span>
                    </button>
                    <div id="answer-{{ $loop->index }}" class="text-gray-700 mt-2 hidden">
                        <p>{!! nl2br(e($faq['answer'])) !!}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <script>
        function toggleAnswer(index) {
            const answer = document.getElementById('answer-' + index);
            const arrow = document.getElementById('arrow-' + index);

            answer.classList.toggle('hidden');

            if (answer.classList.contains('hidden')) {
                arrow.classList.remove('rotate-180');
            } else {
                arrow.classList.add('rotate-180');
            }
        }
    </script>
@endsection