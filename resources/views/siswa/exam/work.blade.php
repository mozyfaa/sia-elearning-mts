@php
    $safeQuestions = $questions->map(fn ($question) => [
        'id' => $question->id, 'position' => $question->position, 'text' => $question->question_text,
        'options' => $question->options->map(fn ($option) => ['id' => $option->id, 'code' => $option->option_code, 'text' => $option->option_text])->values(),
        'saved' => isset($answers[$question->id]) ? (int) $answers[$question->id]->selected_option_id : null,
        'revision' => isset($answers[$question->id]) ? (int) $answers[$question->id]->revision : 0,
    ])->values();
@endphp
<x-layouts.dashboard title="Pengerjaan Tes">
    <x-page-header title="Pengerjaan Tes Seleksi" :breadcrumbs="['Tes Seleksi PPDB' => route('siswa.ppdb.exam.index'), 'Pengerjaan' => null]" />
    <div x-data="ppdbExam(@js($safeQuestions), @js(route('siswa.ppdb.exam.answer', $assignment)), @js(route('siswa.ppdb.exam.submit', $assignment)), {{ (int) $remaining }})" x-init="init()" class="max-w-5xl space-y-5">
        <section class="card flex flex-wrap items-center justify-between gap-4">
            <div><p class="text-muted text-sm">TES SELEKSI PPDB</p><h2 class="text-xl font-bold break-words">{{ $assignment->version->package->name }}</h2><p class="text-muted" x-text="`Soal ${index + 1} dari ${questions.length}`"></p></div>
            <div class="rounded-xl bg-emerald-50 px-5 py-3 text-emerald-900" aria-live="polite"><span class="block text-sm">Sisa waktu</span><strong class="text-2xl tabular-nums" x-text="clock"></strong></div>
        </section>
        <template x-if="questions.length"><section class="card space-y-5">
            <h3 class="text-lg font-bold whitespace-pre-wrap break-words" x-text="questions[index].text"></h3>
            <fieldset class="space-y-3"><legend class="sr-only">Pilih satu jawaban</legend>
                <template x-for="option in questions[index].options" :key="option.id">
                    <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 cursor-pointer hover:bg-emerald-50 focus-within:ring-2 focus-within:ring-emerald-600">
                        <input type="radio" class="mt-1" :name="'question-' + questions[index].id" :value="option.id" :checked="questions[index].selected === option.id" @change="choose(questions[index], option.id)">
                        <span><strong x-text="option.code + '.'"></strong> <span class="whitespace-pre-wrap break-words" x-text="option.text"></span></span>
                    </label>
                </template>
            </fieldset>
            <p class="text-sm" role="status" aria-live="polite" x-text="questions[index].message"></p>
            <button type="button" class="btn-outline" x-show="questions[index].failed" @click="retry(questions[index])">Coba simpan lagi</button>
            <div class="flex flex-wrap justify-between gap-3"><button type="button" class="btn-outline" :disabled="index === 0" @click="index--">Sebelumnya</button><button type="button" class="btn-outline" :disabled="index === questions.length - 1" @click="index++">Berikutnya</button></div>
        </section></template>
        <section class="card space-y-4"><div class="flex flex-wrap justify-between gap-2"><h3 class="font-bold">Navigasi Soal</h3><p class="text-muted" x-text="`${answered} dari ${questions.length} tersimpan`"></p></div>
            <div class="flex flex-wrap gap-2"><template x-for="(question, i) in questions" :key="question.id"><button type="button" class="min-w-11 rounded-lg border px-3 py-2 font-bold" :class="question.saved ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-white text-slate-700 border-slate-300'" :aria-current="index === i ? 'step' : null" :aria-label="`Soal ${i + 1}, ${question.saved ? 'terjawab' : 'belum terjawab'}`" @click="index = i" x-text="i + 1"></button></template></div>
            <p class="text-sm text-muted">Nomor hijau menunjukkan jawaban yang telah dikonfirmasi server.</p>
            <p x-show="busy" class="text-sm text-muted">Tunggu hingga semua jawaban tersimpan sebelum mengirim.</p>
            <button type="button" class="btn-primary" :disabled="busy" @click="$dispatch('open-modal', {name:'submit-exam', form:'exam-submit'})">Kirim Jawaban</button>
        </section>
        <form id="exam-submit" method="POST" action="{{ route('siswa.ppdb.exam.submit', $assignment) }}">@csrf</form>
        <x-confirm-modal name="submit-exam" title="Kirim jawaban?" variant="primary"><p><span x-text="questions.length"></span> soal, <span x-text="answered"></span> terjawab, <span x-text="questions.length - answered"></span> belum dijawab.</p><p class="mt-2">Pengiriman bersifat final dan jawaban tidak dapat diubah.</p></x-confirm-modal>
    </div>
</x-layouts.dashboard>
