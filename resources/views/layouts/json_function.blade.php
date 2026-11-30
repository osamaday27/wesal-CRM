<script>
    // Dependent dropdowns for the location settings (country -> governorate -> city).
    (function ($) {
        if (!$) return;
        const placeholder = @json(__('settings_trans.select_option'));
        const fill = ($select, data) => {
            $select.empty().append(new Option(placeholder, '', true, true)).find('option:first').prop('disabled', true);
            $.each(data || {}, (id, name) => $select.append(new Option(name, id)));
        };

        $(document).on('change', 'select[name="id_country"]', function () {
            const $form = $(this).closest('form');
            const id = $(this).val();
            fill($form.find('select[name="id_governmentes"]'), {});
            fill($form.find('select[name="id_city"]'), {});
            if (!id) return;
            $.getJSON(@json(url('city')) + '/' + encodeURIComponent(id), data => fill($form.find('select[name="id_governmentes"]'), data));
        });

        $(document).on('change', 'select[name="id_governmentes"]', function () {
            const $form = $(this).closest('form');
            const id = $(this).val();
            fill($form.find('select[name="id_city"]'), {});
            if (!id || !$form.find('select[name="id_city"]').length) return;
            $.getJSON(@json(url('area')) + '/' + encodeURIComponent(id), data => fill($form.find('select[name="id_city"]'), data));
        });
    })(window.jQuery);
</script>
