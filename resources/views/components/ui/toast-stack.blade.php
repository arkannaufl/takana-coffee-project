@props([
    // Tumpukan notifikasi: satu tempat tetap di kanan atas, isinya menurun
    // ke bawah supaya beberapa toast tidak saling menimpa.
    'position' => 'top',
])

<div data-toast-stack
     @class([
         'pointer-events-none fixed right-5 z-999999 flex w-[calc(100%-2.5rem)] max-w-sm flex-col items-end gap-3',
         'top-[max(1.25rem,env(safe-area-inset-top))]' => $position === 'top',
         'bottom-5 flex-col-reverse' => $position === 'bottom',
     ])>
    {{ $slot }}
</div>
