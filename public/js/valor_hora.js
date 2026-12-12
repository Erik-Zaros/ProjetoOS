$(document).ready(function () {
    if (!$('#valorHoraForm').length) {
        return;
    }

    function carregarValorHora() {
        AppAjax.get('../public/posto/ajax.php', 'buscarValorHora')
            .done(function (res) {
                if (res && res.success && res.data) {
                    const val = parseFloat(res.data.valor_hora || 0);
                    $('#valor_hora').val(val.toFixed(2));
                }
            })
            .fail(function () {
                Alerta.error('Erro ao carregar valor da hora técnica.');
            });
    }

    carregarValorHora();

    $('#valorHoraForm').on('submit', function (e) {
        e.preventDefault();

        if (window.FormValidator && !FormValidator.validate('#valorHoraForm')) {
            Alerta.warning('Preencha todos os campos obrigatórios.', 'Atenção');
            return;
        }

        AppAjax.post('../public/posto/ajax.php', 'atualizarValorHora', {
            valor_hora: $('#valor_hora').val()
        }, { formSelector: '#valorHoraForm' })
            .done(function (res) {
                if (res && res.success) {
                    Alerta.success(res.message || 'Valor da hora atualizado com sucesso.');
                    carregarValorHora();
                } else {
                    Alerta.error((res && res.message) || 'Erro ao atualizar valor da hora.');
                }
            })
            .fail(function () {
                Alerta.error('Erro ao comunicar com o servidor.');
            });
    });
});
