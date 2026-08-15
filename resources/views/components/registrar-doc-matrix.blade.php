@props(['schoolToSchool' => false])
<div x-show="docMatrixOpen" x-cloak @click.outside="docMatrixPinned = false" @mouseenter="docMatrixHover = true" @mouseleave="docMatrixHover = false" class="absolute right-0 top-full z-20 mt-1 w-140 max-w-[calc(100vw-60px)] rounded-xl border border-slate-200 bg-white p-4 shadow-[0_20px_44px_-12px_rgba(15,23,42,.3)] dark:border-slate-700 dark:bg-slate-800">
    @if (! $schoolToSchool)
        <div class="mb-2 text-[10.5px] font-bold uppercase tracking-wide text-[#16a34a]">A. Direct to learner/parent</div>
        <ul class="m-0 flex flex-col gap-2 pl-4">
            <li class="text-[11.5px] leading-relaxed text-slate-700 dark:text-slate-300"><strong>Form 138 / SF9</strong> — issued at year end or upon withdrawal, for temporary enrollment at the receiving school.</li>
            <li class="text-[11.5px] leading-relaxed text-slate-700 dark:text-slate-300"><strong>Good Moral Certificate</strong> — issued directly once cleared.</li>
            <li class="text-[11.5px] leading-relaxed text-slate-700 dark:text-slate-300"><strong>Certificate of Transfer / Clearance Eligibility</strong> — confirms no outstanding obligations.</li>
            <li class="text-[11.5px] leading-relaxed text-slate-700 dark:text-slate-300"><strong>Diploma / Certificate of Completion</strong> — Grade 6, 10, or 12.</li>
            <li class="text-[11.5px] leading-relaxed text-slate-700 dark:text-slate-300"><strong>CTC of Grades</strong> — for scholarship/grant/evaluation, often stamped "For Evaluation Purposes Only".</li>
        </ul>
    @else
        <div class="mb-2 text-[10.5px] font-bold uppercase tracking-wide text-[#b91c1c]">B. School-to-school only</div>
        <div class="mb-2 text-[11.5px] leading-relaxed text-slate-700 dark:text-slate-300"><strong>SF10 / Form 137</strong> — under DepEd Order No. 54 s. 2016 &amp; No. 11 s. 2018, transmitted strictly school-to-school.</div>
        <div class="mb-2 text-[11px] leading-relaxed text-slate-500"><strong class="text-slate-600 dark:text-slate-400">Standard:</strong> receiving school issues an official Request Form 137-A/SF10.</div>
        <div class="mb-2 text-[11px] leading-relaxed text-slate-500"><strong class="text-slate-600 dark:text-slate-400">Hand-carry exception:</strong> must be in an officially signed and sealed envelope.</div>
        <div class="rounded-lg border border-[#fecaca] bg-[#fef2f2] px-2.5 py-2 text-[11px] leading-relaxed text-[#b91c1c]"><strong>Holds:</strong> Art. XIII, Manual of Regulations for Private Schools — a private school may withhold transfer credentials for an unsettled financial or property obligation. This is MMSC policy, not a DepEd condition on the transfer itself.</div>
    @endif
</div>
