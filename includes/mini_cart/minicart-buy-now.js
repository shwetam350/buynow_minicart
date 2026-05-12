jQuery(document).ready(function($){
    $(document).on('click', '.payu-mini-checkout', function(e){
        e.preventDefault();

        var data = {
            action: 'custom_minicart_buy_now',
            nonce: minicart_ajax_object.nonce 
        };

        $.ajax({
            type: 'POST',
            url: minicart_ajax_object.ajax_url,
            data: data,
            dataType: 'json',
            success: function(response){
                if(response.success){
                    window.location = response.data.redirect_url;
                } else {
                    alert(response.data.message || 'Error during checkout');
                }
            },
            error: function(xhr, status, error){
                console.log('AJAX Error:', status, error);
            }
        });
    });
});
