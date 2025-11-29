// Scripts comunes

function confirmAction(message){
    return confirm(message);
}

function printTicket(elementSelector){
    const el = document.querySelector(elementSelector);
    if (!el) return;
    el.classList.add('printable');
    window.print();
    el.classList.remove('printable');
}

// Simple post helper using jQuery
function postJSON(url, data, onSuccess, onFail){
    $.ajax({
        url: url,
        method: 'POST',
        data: data,
        dataType: 'json'
    }).done(function(res){
        onSuccess && onSuccess(res);
    }).fail(function(xhr){
        var err = {success:false, message: 'Request failed'};
        try { err = JSON.parse(xhr.responseText); } catch(e){}
        onFail && onFail(err);
    });
}

$(function(){
    // sidebar toggle for small screens
    $('#sidebarToggle').on('click', function(e){
        e.preventDefault();
        $('.sidebar').toggleClass('d-none');
    });
});
