<script>
    window.EDENTI_USER_ID = @json(auth()->id());
    window.EDENTI_REALTIME = @json(\App\Services\ApinatorService::frontendConfig(auth()->id()));
    window.EDENTI_FIREBASE = @json(\App\Services\FirebasePushService::frontendConfig());
</script>
<div id="edenti-realtime-toasts" class="fixed bottom-5 right-5 z-[90] flex flex-col gap-2.5 pointer-events-none"></div>
