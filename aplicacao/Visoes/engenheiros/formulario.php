<?php
/**
 * Visão do formulário de engenheiro (cadastrar e editar).
 *
 * Variáveis recebidas do EngenheiroControlador (pelo renderizarFormulario()):
 *   $engenheiro  valores dos campos: 'nome', 'crea', 'telefone', 'email',
 *                'logradouro', 'numero', 'bairro' e 'cidade_id'
 *                (vazio ao cadastrar; ao editar, também terá 'id' e 'ehCliente',
 *                e o telefone já vem pontuado)
 *   $cidades     lista de cidades para o <select>, ordenada por UF e nome;
 *                cada uma com 'id', 'nome' e 'uf'
 *   $erro        mensagem de erro para mostrar acima do formulário, ou null
 *
 * É o mesmo formulário de clientes, trocando o CPF/CNPJ pelo CREA
 * e o aviso "também é engenheiro" por "também é cliente".
 *
 * Componentes do daisyUI usados: alert, card, fieldset, input, select, divider e btn.
 */

/** @var array $engenheiro */
/** @var array $cidades */
/** @var string|null $erro */

// Sem id: é um engenheiro novo (ação "salvar").
// Com id: é um engenheiro existente (ação "atualizar").
$editando = !empty($engenheiro['id']);
$destino  = $editando
    ? 'index.php?pagina=engenheiros&acao=atualizar&id=' . (int) $engenheiro['id']
    : 'index.php?pagina=engenheiros&acao=salvar';

// Cidade atual como texto: ao editar vem do banco como número (1); quando o
// formulário volta com erro, vem do POST como texto ("1"). Igual ao fabricante
// no formulário de equipamentos.
$cidadeAtual = (string) ($engenheiro['cidade_id'] ?? '');

// Agrupa as cidades por UF para o <optgroup>: ['GO' => [...], 'MG' => [...], ...].
// Como o modelo já devolve ordenado por UF e nome, os grupos saem em ordem.
$cidadesPorUf = [];
foreach ($cidades as $cidade) {
    $cidadesPorUf[$cidade['uf']][] = $cidade;
}
?>
<div class="max-w-2xl">

    <?php if (!empty($erro)): ?>
        <div
            role="alert"
            class="alert alert-soft alert-error mb-4"
        >
            <i data-lucide="circle-alert" class="size-4 shrink-0"></i>
            <span><?= htmlspecialchars($erro) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($engenheiro['ehCliente'])): ?>
        <!-- RN12: a pessoa também é cliente. Os dados de pessoa ficam numa linha
             só da tabela pessoa, então mudar aqui muda lá também. -->
        <div
            role="alert"
            class="alert alert-soft alert-info mb-4"
        >
            <i data-lucide="users" class="size-4 shrink-0"></i>
            <span>
                Esta pessoa também é <strong>cliente</strong>. Nome, telefone, e-mail e endereço
                são compartilhados: as alterações aparecem também no cadastro de clientes.
            </span>
        </div>
    <?php endif; ?>

    <?php if (empty($cidades)): ?>
        <!-- Sem cidades, o <select> ficaria vazio e não daria para salvar. -->
        <div
            role="alert"
            class="alert alert-soft alert-warning mb-4"
        >
            <i data-lucide="triangle-alert" class="size-4 shrink-0"></i>
            <span>
                Nenhuma cidade cadastrada.
                <a href="index.php?pagina=cidades&acao=criar" class="link font-semibold">Cadastre uma cidade</a>
                antes de cadastrar engenheiros.
            </span>
        </div>
    <?php endif; ?>

    <form
        method="post"
        action="<?= $destino ?>"
        class="card bg-base-100 shadow-sm"
    >
        <div class="card-body gap-4">

            <!-- ===== Dados do engenheiro ===== -->

            <fieldset class="fieldset">
                <label
                    for="nome"
                    class="fieldset-legend"
                >
                    Nome
                </label>
                <input
                    type="text"
                    id="nome"
                    name="nome"
                    required
                    maxlength="100"
                    autofocus
                    placeholder="Nome completo"
                    value="<?= htmlspecialchars($engenheiro['nome'] ?? '') ?>"
                    class="input w-full"
                >
            </fieldset>

            <!-- CREA e telefone lado a lado a partir da tela "sm" -->
            <div class="grid gap-4 sm:grid-cols-2">
                <fieldset class="fieldset">
                    <label
                        for="crea"
                        class="fieldset-legend"
                    >
                        CREA
                    </label>
                    <!-- uppercase: mostra o que é digitado em maiúsculas, como a sigla das
                         concessionárias. É só visual; quem grava em maiúsculas de verdade é o
                         controlador (mb_strtoupper).
                         placeholder:normal-case: o texto de exemplo não vira maiúsculo.
                         maxlength 20: o tamanho da coluna crea (VARCHAR(20)). -->
                    <input
                        type="text"
                        id="crea"
                        name="crea"
                        required
                        maxlength="20"
                        autocomplete="off"
                        placeholder="Ex.: 0412345601D-MG"
                        value="<?= htmlspecialchars($engenheiro['crea'] ?? '') ?>"
                        class="input w-full uppercase tabular-nums placeholder:normal-case"
                    >
                    <!-- RN02: o banco não aceita dois engenheiros com o mesmo CREA -->
                    <p class="label whitespace-normal">Número do registro no CREA, sem espaços. Não pode repetir.</p>
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="telefone"
                        class="fieldset-legend"
                    >
                        Telefone
                    </label>
                    <!-- type="tel": no celular abre o teclado de telefone.
                         maxlength 15 = "(37) 98888-7777". -->
                    <input
                        type="tel"
                        id="telefone"
                        name="telefone"
                        required
                        maxlength="15"
                        placeholder="(37) 98888-7777"
                        value="<?= htmlspecialchars($engenheiro['telefone'] ?? '') ?>"
                        class="input w-full tabular-nums"
                    >
                    <p class="label whitespace-normal">Com DDD. Pontuação opcional.</p>
                </fieldset>
            </div>

            <fieldset class="fieldset">
                <label
                    for="email"
                    class="fieldset-legend"
                >
                    E-mail
                    <!-- badge-ghost: etiqueta cinza discreta, marcando o campo opcional -->
                    <span class="badge badge-ghost badge-sm font-normal">opcional</span>
                </label>
                <!-- type="email": o navegador confere o formato nome@dominio antes de enviar.
                     Sem "required": o e-mail é opcional (vazio vira NULL no banco). -->
                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="100"
                    placeholder="nome@exemplo.com"
                    value="<?= htmlspecialchars($engenheiro['email'] ?? '') ?>"
                    class="input w-full"
                >
            </fieldset>

            <!-- ===== Endereço ===== -->

            <!-- divider do daisyUI: linha horizontal com um texto;
                 divider-start põe o texto no começo da linha, e não no meio. -->
            <div class="divider divider-start my-0 text-sm font-semibold text-base-content/70">
                Endereço
            </div>

            <!-- Logradouro largo e número estreito: grid de 4 colunas, 3 para o logradouro e 1 para o número -->
            <div class="grid gap-4 sm:grid-cols-4">
                <fieldset class="fieldset sm:col-span-3">
                    <label
                        for="logradouro"
                        class="fieldset-legend"
                    >
                        Logradouro
                    </label>
                    <input
                        type="text"
                        id="logradouro"
                        name="logradouro"
                        required
                        maxlength="100"
                        placeholder="Rua, avenida..."
                        value="<?= htmlspecialchars($engenheiro['logradouro'] ?? '') ?>"
                        class="input w-full"
                    >
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="numero"
                        class="fieldset-legend"
                    >
                        Número
                    </label>
                    <!-- type="text": aceita "S/N" e "120-A" (a coluna é VARCHAR(10)) -->
                    <input
                        type="text"
                        id="numero"
                        name="numero"
                        required
                        maxlength="10"
                        placeholder="Ex.: 120 ou S/N"
                        value="<?= htmlspecialchars($engenheiro['numero'] ?? '') ?>"
                        class="input w-full"
                    >
                </fieldset>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <fieldset class="fieldset">
                    <label
                        for="bairro"
                        class="fieldset-legend"
                    >
                        Bairro
                    </label>
                    <input
                        type="text"
                        id="bairro"
                        name="bairro"
                        required
                        maxlength="60"
                        value="<?= htmlspecialchars($engenheiro['bairro'] ?? '') ?>"
                        class="input w-full"
                    >
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="cidade_id"
                        class="fieldset-legend"
                    >
                        Cidade
                    </label>
                    <!-- <optgroup>: agrupa as opções com um título que não pode ser escolhido
                         (a UF). Ajuda a achar a cidade e separa nomes iguais em estados diferentes. -->
                    <select
                        id="cidade_id"
                        name="cidade_id"
                        required
                        class="select w-full"
                    >
                        <option value="">Selecione</option>
                        <?php foreach ($cidadesPorUf as $uf => $cidadesDaUf): ?>
                            <optgroup label="<?= htmlspecialchars($uf) ?>">
                                <?php foreach ($cidadesDaUf as $cidade): ?>
                                    <option
                                        value="<?= (int) $cidade['id'] ?>"
                                        <?= (string) $cidade['id'] === $cidadeAtual ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($cidade['nome']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </fieldset>
            </div>

            <div class="card-actions mt-2 items-center border-t border-base-300 pt-5">
                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    <i data-lucide="save" class="size-4"></i>
                    Salvar
                </button>
                <a
                    href="index.php?pagina=engenheiros"
                    class="btn btn-ghost"
                >
                    Cancelar
                </a>
            </div>
        </div>
    </form>
</div>
