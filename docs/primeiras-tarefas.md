# Primeiras tarefas

Tarefas pequenas, saídas do que o projeto ainda não faz ou não conferiu. Antes de começar, leia o [guia de contribuição](../CONTRIBUTING.md) e avise na issue, para ninguém fazer em dobro.

| Tarefa | Onde | Pronto quando |
|---|---|---|
| Testar no navegador o envio do logo e o preenchimento por CEP, com o serviço de CEP simulado | `qa/panel.mjs` | o roteiro cobre sucesso e falha dos dois, sem pedido a outro domínio |
| Calcular só o mês à vista na escolha do dia (hoje calcula a janela inteira) | `app/Livewire/Clients/InteractsWithBooking.php`, comentário `ponytail:` | com janela de 365 dias, só um mês é calculado por pedido, com teste |
| Anexar um arquivo `.ics` ao e-mail de confirmação e de remarcação | `app/Mail`, `resources/views/mail` | o arquivo abre no calendário com o horário certo no fuso do negócio, com teste |
| Documentar uma instalação com nginx e PHP-FPM que você testou, com curinga de subdomínio | `README.md` | outra pessoa sobe seguindo o texto |
