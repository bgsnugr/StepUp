(() => {
    const query = (selector, scope = document) => scope.querySelector(selector);
    const queryAll = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));
    const promoDrafts = query('[data-promo-drafts]');
    const promoEmpty = query('[data-promo-empty]');
    const promoTemplate = query('#promoDraftTemplate');
    const previewPromoSection = query('[data-preview-promos]');
    const previewPromoList = query('[data-preview-promo-list]');
    const previewEmpty = query('[data-preview-empty]');
    const imageUrls = new WeakMap();
    let promoNumber = parseInt(promoDrafts.dataset.nextPromoIndex, 10) || 0;

    function setInputPreviewUrl(input) {
        const previousUrl = imageUrls.get(input);
        if (previousUrl) {
            URL.revokeObjectURL(previousUrl);
            imageUrls.delete(input);
        }

        const file = input.files && input.files[0];
        if (file) {
            imageUrls.set(input, URL.createObjectURL(file));
        }
    }

    function safeLink(value) {
        const link = value.trim();
        if (!link) {
            return '';
        }

        if (link.charAt(0) === '/' && link.charAt(1) !== '/') {
            return link;
        }

        try {
            const parsed = new URL(link);
            return ['http:', 'https:'].includes(parsed.protocol) ? parsed.href : '';
        } catch (error) {
            return '';
        }
    }

    function updateHeroPreview() {
        const enabled = query('[data-hero-active]').checked;
        const preview = query('[data-preview-hero]');
        const empty = query('[data-preview-hero-empty]');
        const title = query('[data-hero-title]').value.trim();
        const description = query('[data-hero-description]').value.trim();
        const buttonText = query('[data-hero-button]').value.trim();
        const buttonUrl = safeLink(query('[data-hero-url]').value);
        const heroImageInput = query('[data-hero-image]');
        const imageUrl = imageUrls.get(heroImageInput)
            || heroImageInput.dataset.existingImage;

        preview.hidden = !enabled;
        empty.hidden = enabled;
        query('[data-preview-hero-title]').textContent = title;
        query('[data-preview-hero-description]').textContent = description;

        const button = query('[data-preview-hero-button]');
        button.textContent = buttonText;
        button.hidden = !buttonText || !buttonUrl;
        if (buttonUrl) {
            button.href = buttonUrl;
        } else {
            button.removeAttribute('href');
        }

        const image = query('[data-preview-hero-image]');
        image.hidden = !imageUrl;
        if (imageUrl) {
            image.src = imageUrl;
        } else {
            image.removeAttribute('src');
        }
    }

    function makeImage(url, alt) {
        const image = document.createElement('img');
        image.alt = alt;
        if (url) {
            image.src = url;
        } else {
            image.hidden = true;
        }
        return image;
    }

    function updatePromoPreview() {
        const activePromos = queryAll('[data-promo-card]', promoDrafts)
            .filter((card) => query('[data-promo-active]', card).checked);

        promoEmpty.hidden = promoDrafts.querySelectorAll('[data-promo-card]').length > 0;
        previewPromoList.replaceChildren();

        activePromos.forEach((card) => {
            const column = document.createElement('div');
            column.className = 'col-6';

            const article = document.createElement('article');
            article.className = 'homepage-preview-promo';

            const image = makeImage(
                imageUrls.get(query('[data-promo-image]', card))
                    || query('[data-promo-image]', card).dataset.existingImage,
                query('[data-promo-title]', card).value.trim()
            );
            article.appendChild(image);

            const copy = document.createElement('div');
            copy.className = 'homepage-preview-promo-copy';

            const title = document.createElement('h6');
            title.textContent = query('[data-promo-title]', card).value.trim();
            copy.appendChild(title);

            const descriptionText = query('[data-promo-description]', card).value.trim();
            if (descriptionText) {
                const description = document.createElement('p');
                description.className = 'small text-muted mb-2';
                description.textContent = descriptionText;
                copy.appendChild(description);
            }

            const buttonText = query('[data-promo-button]', card).value.trim();
            const buttonUrl = safeLink(query('[data-promo-url]', card).value);
            if (buttonText && buttonUrl) {
                const link = document.createElement('a');
                link.className = 'btn btn-outline-dark btn-sm';
                link.textContent = buttonText;
                link.href = buttonUrl;
                copy.appendChild(link);
            }

            article.appendChild(copy);
            column.appendChild(article);
            previewPromoList.appendChild(column);
        });

        previewPromoSection.hidden = activePromos.length === 0;
    }

    function selectedProducts(sectionKey) {
        return queryAll(`[data-product-option="${sectionKey}"]`)
            .map((row, index) => ({
                row,
                index,
                selected: query(`[data-product-selected="${sectionKey}"]`, row).checked,
                active: query(`[data-product-active="${sectionKey}"]`, row).checked,
                order: parseInt(query(`[data-product-order="${sectionKey}"]`, row).value, 10),
                id: row.dataset.productId,
                name: row.dataset.productName,
                brand: row.dataset.productBrand,
                price: row.dataset.productPrice,
                image: row.dataset.productImage,
            }))
            .filter((product) => product.selected && product.active)
            .sort((left, right) => {
                const leftOrder = Number.isNaN(left.order) ? left.index + 1 : left.order;
                const rightOrder = Number.isNaN(right.order) ? right.index + 1 : right.order;
                return leftOrder - rightOrder || left.index - right.index;
            });
    }

    function makeProductCard(product) {
        const column = document.createElement('div');
        column.className = 'col-6';

        const article = document.createElement('article');
        article.className = 'homepage-preview-product';
        article.appendChild(makeImage(product.image, product.name));

        const copy = document.createElement('div');
        copy.className = 'homepage-preview-product-copy';

        const name = document.createElement('h6');
        name.textContent = product.name;
        copy.appendChild(name);

        const brand = document.createElement('p');
        brand.textContent = product.brand || 'Merek tidak tersedia';
        copy.appendChild(brand);

        const price = document.createElement('p');
        price.className = 'fw-semibold mt-1';
        price.textContent = 'Rp' + Number(product.price).toLocaleString('id-ID');
        copy.appendChild(price);

        article.appendChild(copy);
        column.appendChild(article);
        return column;
    }

    function updateProductPreview(sectionKey) {
        const enabled = query(`[data-section-active="${sectionKey}"]`).checked;
        const section = query(`[data-preview-products="${sectionKey}"]`);
        const list = query(`[data-preview-product-list="${sectionKey}"]`);
        let products = selectedProducts(sectionKey);

        if (sectionKey === 'arrivals') {
            const limit = parseInt(query('[data-arrivals-limit]').value, 10);
            if (!Number.isNaN(limit) && limit > 0) {
                products = products.slice(0, limit);
            }
        }

        section.hidden = !enabled;
        list.replaceChildren();

        if (!products.length) {
            const empty = document.createElement('div');
            empty.className = 'col-12 small text-muted';
            empty.textContent = 'Pilih produk aktif dari katalog untuk pratinjau draft.';
            list.appendChild(empty);
            return;
        }

        products.forEach((product) => list.appendChild(makeProductCard(product)));
    }

    function updatePreview() {
        updateHeroPreview();
        updatePromoPreview();
        updateProductPreview('featured');
        updateProductPreview('arrivals');

        const previewSections = [
            query('[data-preview-hero]'),
            query('[data-preview-promos]'),
            query('[data-preview-products="featured"]'),
            query('[data-preview-products="arrivals"]'),
        ];
        previewEmpty.hidden = previewSections.some((section) => !section.hidden);
    }

    function addPromoDraft() {
        const card = promoTemplate.content.firstElementChild.cloneNode(true);
        const index = promoNumber;
        promoNumber += 1;
        queryAll('[name]', card).forEach((input) => {
            input.name = input.name.split('__INDEX__').join(index);

            if (input.name.endsWith('[sort_order]')) {
                input.value = String(index);
            }
        });
        query('[data-promo-heading]', card).textContent = `Banner promosi ${index + 1}`;
        promoDrafts.appendChild(card);
        updatePreview();
    }

    document.addEventListener('input', updatePreview);
    document.addEventListener('change', (event) => {
        if (event.target.matches('[data-hero-image], [data-promo-image]')) {
            setInputPreviewUrl(event.target);
        }
        updatePreview();
    });

    document.addEventListener('click', (event) => {
        const addButton = event.target.closest('[data-add-promo]');
        if (addButton) {
            addPromoDraft();
            return;
        }

        const removeButton = event.target.closest('[data-remove-promo]');
        if (removeButton) {
            const card = removeButton.closest('[data-promo-card]');
            const input = query('[data-promo-image]', card);
            const url = imageUrls.get(input);
            if (url) {
                URL.revokeObjectURL(url);
            }
            card.remove();
            updatePreview();
        }

        if (event.target.closest('[data-reset-draft]')) {
            window.location.reload();
        }
    });

    queryAll('[data-hero-image], [data-promo-image]').forEach((input) => {
        if (input.dataset.existingImage) {
            imageUrls.set(input, input.dataset.existingImage);
        }
    });

    updatePreview();
})();
