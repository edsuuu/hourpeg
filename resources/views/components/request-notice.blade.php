{{-- Molde do aviso de falha. resources/js/app.js põe uma cópia logo depois do que a pessoa tocou. --}}
<template id="request-notice">
    <div data-request-notice role="alert" class="col-span-full flex animate-fit scroll-mb-4 flex-wrap items-center justify-between gap-3 rounded-field border border-danger bg-danger-bg p-3 text-danger">
        <p class="min-w-40 flex-1 font-medium"></p>
        <x-button variant="secondary"></x-button>
    </div>
</template>
