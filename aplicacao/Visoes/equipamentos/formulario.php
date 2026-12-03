<?php
/**
 * Visão do formulário de equipamento (cadastrar e editar).
 *
 * Variáveis recebidas do EquipamentoControlador (pelo renderizarFormulario()):
 *   $equipamento  valores dos campos: 'fabricante_id', 'tipo', 'modelo', 'potenciaW',
 *                 'precoAtual' (já com vírgula, ex.: "1.234,50") e 'garantiaAnos'
 *                 (vazio ao cadastrar; ao editar, também terá o 'id')
 *   $fabricantes  lista de fabricantes para o <select>; cada um com 'id', 'nome' e 'paisOrigem'
 *   $erro         mensagem de erro para mostrar acima do formulário, ou null
 *
 * Componentes do daisyUI usados: alert, card, fieldset, input, select e btn.
 */

/** @var array $equipamento */
/** @var array $fabricantes */
/** @var string|null $erro */

// Sem id: é um equipamento novo (ação "salvar").
// Com id: é um equipamento existente (ação "atualizar").
$editando = !empty($equipamento['id']);
$destino  = $editando
    ? 'index.php?pagina=equipamentos&acao=atualizar&id=' . (int) $equipamento['id']
    : 'index.php?pagina=equipamentos&acao=salvar';

// Valores atuais dos dois <select>, como texto.
// Ao editar, o banco manda o fabricante_id como número (6); quando o formulário
// volta com erro, ele vem do POST como texto ("6"). Com (string), os dois casos
// podem ser comparados com === no "selected".
$fabricanteAtual = (string) ($equipamento['fabricante_id'] ?? '');
$tipoAtual       = (string) ($equipamento['tipo'] ?? '');
?>
<div class="max-w-2xl">

    <?php if (!empty($erro)): ?>
        <!-- alert-soft alert-error: fundo vermelho clarinho, igual ao aviso do layout -->
        <div
            role="alert"
            class="alert alert-soft alert-error mb-4"
        >
            <i data-lucide="circle-alert" class="size-4 shrink-0"></i>
            <span><?= htmlspecialchars($erro) ?></span>
        </div>
    <?php endif; ?>

    <?php if (empty($fabricantes)): ?>
        <!-- Sem fabricantes, o <select> ficaria vazio e não daria para salvar. -->
        <div
            role="alert"
            class="alert alert-soft alert-warning mb-4"
        >
            <i data-lucide="triangle-alert" class="size-4 shrink-0"></i>
            <span>
                Nenhum fabricante cadastrado.
                <a href="index.php?pagina=fabricantes&acao=criar" class="link font-semibold">Cadastre um fabricante</a>
                antes de cadastrar equipamentos.
            </span>
        </div>
    <?php endif; ?>

    <!-- card: caixa branca arredondada com sombra; o card-body dá o espaço interno -->
    <form
        method="post"
        action="<?= $destino ?>"
        class="card bg-base-100 shadow-sm"
    >
        <div class="card-body gap-4">

            <!-- Fabricante e tipo lado a lado (no celular, um embaixo do outro).
                 grid sm:grid-cols-2: uma coluna no celular, duas a partir da tela "sm". -->
            <div class="grid gap-4 sm:grid-cols-2">
                <!-- fieldset: agrupa o título do campo (fieldset-legend) e o campo -->
                <fieldset class="fieldset">
                    <label
                        for="fabricante_id"
                        class="fieldset-legend"
                    >
                        Fabricante
                    </label>
                    <!-- As opções vêm do banco (Fabricante::listar()): o value é o id,
                         que é o que a coluna fabricante_id guarda; o texto é o nome. -->
                    <select
                        id="fabricante_id"
                        name="fabricante_id"
                        required
                        autofocus
                        class="select w-full"
                    >
                        <option value="">Selecione</option>
                        <?php foreach ($fabricantes as $fabricante): ?>
                            <option
                                value="<?= (int) $fabricante['id'] ?>"
                                <?= (string) $fabricante['id'] === $fabricanteAtual ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($fabricante['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="tipo"
                        class="fieldset-legend"
                    >
                        Tipo
                    </label>
                    <!-- TIPOS: a chave ('string_box') vai no value e é o que o banco grava;
                         o valor ('String box') é o texto que o usuário vê. -->
                    <select
                        id="tipo"
                        name="tipo"
                        required
                        class="select w-full"
                    >
                        <option value="">Selecione</option>
                        <?php foreach (Equipamento::TIPOS as $valorTipo => $textoTipo): ?>
                            <option
                                value="<?= $valorTipo ?>"
                                <?= $valorTipo === $tipoAtual ? 'selected' : '' ?>
                            >
                                <?= $textoTipo ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </fieldset>
            </div>

            <fieldset class="fieldset">
                <label
                    for="modelo"
                    class="fieldset-legend"
                >
                    Modelo
                </label>
                <!-- maxlength 100: o tamanho da coluna modelo (VARCHAR(100)) -->
                <input
                    type="text"
                    id="modelo"
                    name="modelo"
                    required
                    maxlength="100"
                    placeholder="Ex.: HiKu6 CS6W-550MS"
                    value="<?= htmlspecialchars($equipamento['modelo'] ?? '') ?>"
                    class="input w-full"
                >
            </fieldset>

            <!-- Potência, preço e garantia: três colunas a partir da tela "sm" -->
            <div class="grid gap-4 sm:grid-cols-3">
                <fieldset class="fieldset">
                    <label
                        for="potenciaW"
                        class="fieldset-legend"
                    >
                        Potência
                    </label>
                    <!-- <label class="input">: a caixa do campo, com o "W" dentro dela.
                         O <span class="label"> no fim vira um sufixo, separado por uma linha. -->
                    <label class="input w-full">
                        <!-- type="number": o celular abre o teclado numérico e o navegador
                             só aceita números; min="1": o CHECK potenciaW > 0.
                             Sem "required": a potência é opcional. -->
                        <input
                            type="number"
                            id="potenciaW"
                            name="potenciaW"
                            min="1"
                            step="1"
                            placeholder="Ex.: 550"
                            value="<?= htmlspecialchars((string) ($equipamento['potenciaW'] ?? '')) ?>"
                        >
                        <span class="label">W</span>
                    </label>
                    <!-- label do daisyUI: texto de ajuda, menor e mais claro, abaixo do campo -->
                    <p class="label whitespace-normal">Vazio para estrutura, string box e cabo.</p>
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="precoAtual"
                        class="fieldset-legend"
                    >
                        Preço atual
                    </label>
                    <!-- O "R$" no começo vira um prefixo.
                         type="text" (e não "number"): o campo number não aceita vírgula
                         nem ponto de milhar ("1.234,56"); quem converte é o controlador.
                         inputmode="decimal": mesmo sendo texto, o celular abre o teclado numérico. -->
                    <label class="input w-full">
                        <span class="label">R$</span>
                        <input
                            type="text"
                            id="precoAtual"
                            name="precoAtual"
                            required
                            inputmode="decimal"
                            placeholder="1.234,56"
                            value="<?= htmlspecialchars($equipamento['precoAtual'] ?? '') ?>"
                        >
                    </label>
                </fieldset>

                <fieldset class="fieldset">
                    <label
                        for="garantiaAnos"
                        class="fieldset-legend"
                    >
                        Garantia
                    </label>
                    <!-- min 0 (CHECK garantiaAnos >= 0) e max 100, os mesmos limites do controlador -->
                    <label class="input w-full">
                        <input
                            type="number"
                            id="garantiaAnos"
                            name="garantiaAnos"
                            required
                            min="0"
                            max="100"
                            step="1"
                            placeholder="Ex.: 12"
                            value="<?= htmlspecialchars((string) ($equipamento['garantiaAnos'] ?? '')) ?>"
                        >
                        <span class="label">anos</span>
                    </label>
                    <p class="label whitespace-normal">0 = sem garantia.</p>
                </fieldset>
            </div>

            <!-- card-actions: a linha dos botões, separada dos campos por uma borda -->
            <div class="card-actions mt-2 items-center border-t border-base-300 pt-5">
                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    <i data-lucide="save" class="size-4"></i>
                    Salvar
                </button>
                <!-- btn-ghost: botão sem fundo, que só fica cinza ao passar o mouse -->
                <a
                    href="index.php?pagina=equipamentos"
                    class="btn btn-ghost"
                >
                    Cancelar
                </a>
            </div>
        </div>
    </form>
</div>
