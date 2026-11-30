<div id="details-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 p-4" role="dialog" aria-modal="true" aria-labelledby="details-modal-title">
    <div class="w-full max-w-5xl max-h-[90vh] overflow-y-auto rounded-lg bg-white shadow-2xl">
        <div class="flex justify-end border-b border-gray-200 px-6 py-3">
            <button type="button" id="details-modal-close" class="text-2xl leading-none text-gray-500 hover:text-gray-900" aria-label="Fechar">&times;</button>
        </div>

        <div class="flex flex-row items-start gap-6 p-6">
            <div class="w-56 shrink-0" style="width: 220px;">
                <div id="details-modal-images" class="hidden space-y-4"></div>
                <div id="details-modal-no-image" class="flex aspect-square items-center justify-center rounded-md bg-gray-100 text-sm text-gray-400">Sem imagem</div>
            </div>
            <div class="min-w-0 flex-1 w-full">
                <div class="mb-5 border-b border-gray-200 pb-4">
                    <p id="details-modal-type" class="text-xs font-bold uppercase tracking-wider text-indigo-600"></p>
                    <h2 id="details-modal-title" class="mt-1 text-2xl font-bold text-gray-900"></h2>
                </div>
                <dl id="details-modal-fields" class="grid grid-cols-1 gap-4 sm:grid-cols-2"></dl>
            </div>
        </div>
    </div>
</div>

<div id="image-preview-modal" class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/90 p-4" style="z-index: 9999;" role="dialog" aria-modal="true" aria-label="Imagem ampliada">
    <div class="relative w-[96vw] max-w-[1152px]">
        <button type="button" id="image-preview-close" class="absolute right-3 top-3 z-10 rounded-full bg-black/70 px-3 py-1 text-3xl leading-none text-white hover:bg-black" aria-label="Fechar imagem ampliada">&times;</button>
        <img id="image-preview-image" class="max-h-[88vh] w-full rounded-lg object-contain shadow-2xl" alt="">
    </div>
</div>

<script>
    (() => {
        const modal = document.getElementById('details-modal');
        const closeButton = document.getElementById('details-modal-close');
        const title = document.getElementById('details-modal-title');
        const type = document.getElementById('details-modal-type');
        const adminOnlyFields = new Set(['ID', 'Usuário responsável', 'Status']);
        const images = document.getElementById('details-modal-images');
        const noImage = document.getElementById('details-modal-no-image');
        const fields = document.getElementById('details-modal-fields');
        const imagePreviewModal = document.getElementById('image-preview-modal');
        const imagePreviewImage = document.getElementById('image-preview-image');
        const imagePreviewClose = document.getElementById('image-preview-close');
        let imagePreviewTrigger = null;

        // Coloca o lightbox diretamente no body para escapar de stacking contexts dos containers do dashboard.
        document.body.appendChild(imagePreviewModal);

        const closeImagePreview = () => {
            imagePreviewModal.classList.add('hidden');
            imagePreviewModal.classList.remove('flex');
            imagePreviewImage.removeAttribute('src');
            imagePreviewTrigger?.focus();
            imagePreviewTrigger = null;
        };

        const openImagePreview = (image, trigger) => {
            imagePreviewTrigger = trigger;
            imagePreviewImage.src = image.src;
            imagePreviewImage.alt = image.alt;
            imagePreviewModal.classList.remove('hidden');
            imagePreviewModal.classList.add('flex');
            imagePreviewClose.focus();
        };

        const closeModal = () => {
            closeImagePreview();
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        document.querySelectorAll('.js-details-button').forEach((button) => {
            button.addEventListener('click', () => {
                const details = JSON.parse(atob(button.dataset.details));
                const entries = Object.entries(details.fields);

                type.textContent = details.type;
                title.textContent = details.fields.Nome;
                fields.replaceChildren(...entries.map(([label, value]) => {
                    const wrapper = document.createElement('div');
                    const heading = document.createElement('dt');
                    const content = document.createElement('dd');

                    heading.className = 'text-xs font-semibold uppercase tracking-wide text-gray-500';
                    content.className = 'mt-1 break-words text-sm text-gray-900';
                    heading.textContent = label;
                    if (adminOnlyFields.has(label)) {
                        const visibilityTag = document.createElement('span');
                        visibilityTag.className = 'ml-2 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold normal-case tracking-normal text-amber-800';
                        visibilityTag.textContent = 'visibilidade: admin';
                        heading.append(visibilityTag);
                    }
                    content.textContent = value ?? 'Não informado';
                    wrapper.append(heading, content);
                    return wrapper;
                }));

                const imageUrls = details.images || (details.image ? [details.image] : []);
                images.replaceChildren(...imageUrls.map((url, index) => {
                    const trigger = document.createElement('button');
                    const image = document.createElement('img');

                    trigger.type = 'button';
                    trigger.className = 'block w-full cursor-zoom-in rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500';
                    trigger.setAttribute('aria-label', `Ampliar imagem ${index + 1} de ${details.type}`);
                    image.src = url;
                    image.alt = `${details.type} - imagem ${index + 1}`;
                    image.className = 'block aspect-square w-full rounded-md object-cover';

                    trigger.append(image);
                    trigger.addEventListener('click', () => openImagePreview(image, trigger));
                    return trigger;
                }));
                images.classList.toggle('hidden', imageUrls.length === 0);
                noImage.classList.toggle('hidden', imageUrls.length > 0);
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            });
        });

        closeButton.addEventListener('click', closeModal);
        imagePreviewClose.addEventListener('click', closeImagePreview);
        imagePreviewModal.addEventListener('click', (event) => {
            if (event.target === imagePreviewModal) closeImagePreview();
        });
        modal.addEventListener('click', (event) => {
            if (event.target === modal) closeModal();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                if (!imagePreviewModal.classList.contains('hidden')) {
                    closeImagePreview();
                } else {
                    closeModal();
                }
            }
        });
    })();
</script>
