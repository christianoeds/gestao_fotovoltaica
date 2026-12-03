<?php
/**
 * Visão do formulário de cliente (cadastrar e editar).
 *
 * Variáveis recebidas do ClienteControlador (pelo renderizarFormulario()):
 *   $cliente  valores dos campos: 'nome', 'cpfCnpj', 'telefone', 'email',
 *             'logradouro', 'numero', 'bairro' e 'cidade_id'
 *             (vazio ao cadastrar; ao editar, também terá 'id' e 'ehEngenheiro',
 *             e o CPF/CNPJ e o telefone já vêm pontuados)
 *   $cidades  lista de cidades para o <select>, ordenada por UF e nome;
 *             cada uma com 'id', 'nome' e 'uf'
 *   $erro     mensagem de erro para mostrar acima do formulário, ou null
 *   $origem   forma de cadastro (a aba escolhida): 'nova' (pessoa nova, todos os campos)
 *             ou 'engenheiro' (aproveitar um engenheiro já cadastrado, RN12)
 *   $engenheiros  na aba 'engenheiro': os engenheiros que ainda não são clientes
 *             (Engenheiro::listarSemCliente), com 'pessoa_id', 'nome', 'crea', 'cidade' e 'uf'
 *
 * Componentes do daisyUI usados: tabs, alert, card, fieldset, input, select, divider e btn.
 */

/** @var array $cliente */
/** @var array $cidades */
/** @var string|null $erro */
/** @var string $origem */
/** @var array $engenheiros */

// Sem id: é um cliente novo (ação "salvar").
// Com id: é um cliente existente (ação "atualizar").
$editando = !empty($cliente['id']);
$destino  = $editando
    ? 'index.php?pagina=clientes&acao=atualizar&id=' . (int) $cliente['id']
    : 'index.php?pagina=clientes&acao=salvar';

// Cidade atual como texto: ao editar vem do banco como número (1); quando o
// formulário volta com erro, vem do POST como texto ("1"). Igual ao fabricante
// no formulário de equipamentos.
$cidadeAtual = (string) ($cliente['cidade_id'] ?? '');

// Engenheiro escolhido na aba "Engenheiro já cadastrado" (quando o formulário volta com erro).
$pessoaAtual = (string) ($cliente['pessoa_id'] ?? '');

// Agrupa as cidades por UF para o <optgroup>: ['GO' => [...], 'MG' => [...], ...].
// Como o modelo já devolve ordenado por UF e nome, os grupos saem em ordem.
$cidadesPorUf = [];
foreach ($cidades as $cidade) {
    $cidadesPorUf[$cidade['uf']][] = $cidade;
}
?>
<div class="max-w-2xl">

    <?php if (!$editando): ?>
        <!-- Abas: as duas formas de cadastrar um cliente (UC01, passo 2).
             tabs tabs-box do daisyUI: abas dentro de uma caixa; tab-active marca a aba atual,
             e o fundo âmbar (bg-primary) a destaca, já que a caixa também é branca.
             Cada aba é um link comum: trocar de aba abre a página de novo, com outro "origem". -->
        <div role="tablist" class="tabs tabs-box mb-4 w-fit bg-base-100 shadow-sm">
            <a
                role="tab"
                href="index.php?pagina=clientes&acao=criar"
                class="tab gap-2 <?= $origem === 'nova' ? 'tab-active bg-primary font-semibold text-primary-content' : '' ?>"
            >
                <i data-lucide="user-plus" class="size-4"></i>
                Pessoa nova
            </a>
            <a
                role="tab"
                href="index.php?pagina=clientes&acao=criar&origem=engenheiro"
                class="tab gap-2 <?= $origem === 'engenheiro' ? 'tab-active bg-primary font-semibold text-primary-content' : '' ?>"
            >
                <i data-lucide="user-cog" class="size-4"></i>
                <!-- No celular, só "Engenheiro", para as duas abas caberem na mesma linha.
                     O texto fica num <span> só: o gap-2 da aba separaria os pedaços. -->
                <span>Engenheiro<span class="hidden sm:inline"> já cadastrado</span></span>
            </a>
        </div>
    <?php endif; ?>

    <?php if (!empty($erro)): ?>
        <div
            role="alert"
            class="alert alert-soft alert-error mb-4"
        >
            <i data-lucide="circle-alert" class="size-4 shrink-0"></i>
            <span><?= htmlspecialchars($erro) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($cliente['ehEngenheiro'])): ?>
        <!-- RN12: a pessoa também é engenheiro. Os dados de pessoa ficam numa linha
             só da tabela pessoa, então mudar aqui muda lá também. -->
        <div
            role="alert"
            class="alert alert-soft alert-info mb-4"
        >
            <i data-lucide="user-cog" class="size-4 shrink-0"></i>
            <span>
                Esta pessoa também é <strong>engenheiro</strong>. Nome, telefone, e-mail e endereço
                são compartilhados: as alterações aparecem também no cadastro de engenheiros.
            </span>
        </div>
    <?php endif; ?>

    <?php if ($origem === 'engenheiro'): ?>

        <!-- ===== Aba "Engenheiro já cadastrado" (RN12) ===== -->

        <?php if (empty($engenheiros)): ?>
            <!-- Lista vazia: não há engenheiro que ainda não seja cliente. -->
            <div class="rounded-box border border-dashed border-base-300 bg-base-100 p-8 text-center text-base-content/60">
                Todos os engenheiros já estão cadastrados como clientes.
                <a href="index.php?pagina=clientes&acao=criar" class="link font-semibold">Cadastrar uma pessoa nova</a>.
            </div>
        <?php else: ?>
            <form
                method="post"
                action="index.php?pagina=clientes&acao=salvar"
                class="card bg-base-100 shadow-sm"
            >
                <!-- Campo escondido: avisa o controlador que é esta aba (vai no POST, não aparece na tela) -->
                <input type="hidden" name="origem" value="engenheiro">

                <div class="card-body gap-4">
                    <p class="text-sm text-base-content/70">
                        Nome, telefone, e-mail e endereço vêm do cadastro de engenheiros.
                        Escolha o engenheiro e informe só o CPF.
                    </p>

                    <fieldset class="fieldset">
                        <label
                            for="pessoa_id"
                            class="fieldset-legend"
                        >
                            Engenheiro
                        </label>
                        <!-- O value é o pessoa_id (não o id do engenheiro): é a pessoa que
                             ganha a linha nova na tabela cliente (Cliente::inserirDePessoa). -->
                        <select
                            id="pessoa_id"
                            name="pessoa_id"
                            required
                            autofocus
                            class="select w-full"
                        >
                            <option value="">Selecione</option>
                            <?php foreach ($engenheiros as $engenheiro): ?>
                                <option
                                    value="<?= (int) $engenheiro['pessoa_id'] ?>"
                                    <?= (string) $engenheiro['pessoa_id'] === $pessoaAtual ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($engenheiro['nome']) ?>
                                    (CREA <?= htmlspecialchars($engenheiro['crea']) ?>,
                                    <?= htmlspecialchars($engenheiro['cidade']) ?>/<?= htmlspecialchars($engenheiro['uf']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="label whitespace-normal">Só aparecem os engenheiros que ainda não são clientes.</p>
                    </fieldset>

                    <fieldset class="fieldset">
                        <label
                            for="cpfCnpj"
                            class="fieldset-legend"
                        >
                            CPF
                        </label>
                        <!-- Só CPF: engenheiro é pessoa física. maxlength 14 = "000.000.000-00". -->
                        <input
                            type="text"
                            id="cpfCnpj"
                            name="cpfCnpj"
                            required
                            maxlength="14"
                            inputmode="numeric"
                            placeholder="000.000.000-00"
                            value="<?= htmlspecialchars($cliente['cpfCnpj'] ?? '') ?>"
                            class="input w-full tabular-nums sm:w-60"
                        >
                    </fieldset>

                    <div class="card-actions mt-2 items-center border-t border-base-300 pt-5">
                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            <i data-lucide="save" class="size-4"></i>
                            Salvar
                        </button>
                        <a
                            href="index.php?pagina=clientes"
                            class="btn btn-ghost"
                        >
                            Cancelar
                        </a>
                    </div>
                </div>
            </form>
        <?php endif; ?>

    <?php else: ?>

    <!-- ===== Aba "Pessoa nova" (e a edição): todos os campos ===== -->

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
                antes de cadastrar clientes.
            </span>
        </div>
    <?php endif; ?>

    <form
        method="post"
        action="<?= $destino ?>"
        class="card bg-base-100 shadow-sm"
    >
        <div class="card-body gap-4">

            <!-- ===== Dados do cliente ===== -->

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
                    placeholder="Nome completo ou nome da empresa"
                    value="<?= htmlspecialchars($cliente['nome'] ?? '') ?>"
                    class="input w-full"
                >
            </fieldset>

            <!-- CPF/CNPJ e telefone lado a lado a partir da tela "sm" -->
            <div class="grid gap-4 sm:grid-cols-2">
                <fieldset class="fieldset">
                    <label
                        for="cpfCnpj"
                        class="fieldset-legend"
                    >
                        CPF ou CNPJ
                    </label>
                    <!-- type="text" + inputmode="numeric": o celular abre o teclado de números,
                         mas o campo aceita a pontuação. maxlength 18 = "12.345.678/0001-99". -->
                    <input
                        type="text"
                        id="cpfCnpj"
                        name="cpfCnpj"
                        required
                        maxlength="18"
                        inputmode="numeric"
                        placeholder="000.000.000-00"
                        value="<?= htmlspecialchars($cliente['cpfCnpj'] ?? '') ?>"
                        class="input w-full tabular-nums"
                    >
                    <!-- RN01: o tipo de cliente sai do tamanho do documento -->
                    <p class="label whitespace-normal">CPF (11 dígitos) para pessoa física, CNPJ (14) para empresa.</p>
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
                        value="<?= htmlspecialchars($cliente['telefone'] ?? '') ?>"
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
                    value="<?= htmlspecialchars($cliente['email'] ?? '') ?>"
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
                        value="<?= htmlspecialchars($cliente['logradouro'] ?? '') ?>"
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
                        value="<?= htmlspecialchars($cliente['numero'] ?? '') ?>"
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
                        value="<?= htmlspecialchars($cliente['bairro'] ?? '') ?>"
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
                    href="index.php?pagina=clientes"
                    class="btn btn-ghost"
                >
                    Cancelar
                </a>
            </div>
        </div>
    </form>

    <?php endif; ?>
</div>
