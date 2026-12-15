<?php

declare(strict_types=1);

namespace App\Api\V1;

use App\Api\Reponse;
use App\Model\CustomerModel;
use App\Model\OrderModel;
use App\Model\UserModel;
use App\Validation\OrderValidator;
use Flight;
use flight\Engine;

class OrderControllerV1
{
    /** @var Engine<object> */
    private $app;

    private OrderModel $orders;
    private CustomerModel $customers;
    private UserModel $users;
    private OrderValidator $validator;
    private Reponse $reponse;

    /** @param Engine<object> $app */
    public function __construct(
        Engine $app,
        OrderModel $orders,
        CustomerModel $customers,
        UserModel $users,
        OrderValidator $validator,
        Reponse $reponse
    ) {
        $this->app       = $app;
        $this->orders    = $orders;
        $this->customers = $customers;
        $this->users     = $users;
        $this->validator = $validator;
        $this->reponse   = $reponse;
    }

    public function index(): void
    {
        $liste = array_map([OrderPresenterV1::class, 'present'], $this->orders->all());
        $this->reponse->ok($liste);
    }

    public function show(string $id): void
    {
        $order = $this->orders->find((int) $id);
        if ($order === null) {
            $this->reponse->erreur('Passage introuvable', 404);
            return;
        }

        $this->reponse->ok(OrderPresenterV1::present($order));
    }

    public function store(): void
    {
        $input = $this->readJson();
        if ($input === null) {
            return;
        }

        $result = $this->validate($input, [], true);
        if ($result['errors'] !== []) {
            $this->validationError($result['errors']);
            return;
        }

        $data = $result['data'];
        $id   = $this->orders->create(
            (int) $data['customer_id'],
            (int) $data['created_by'],
            (string) $data['visit_date'],
            $data['lines']
        );

        $order = $this->orders->find($id);
        if ($order === null) {
            $this->reponse->erreur('Erreur interne du serveur', 500);
            return;
        }

        $this->reponse->created(OrderPresenterV1::present($order), '/api/v1/orders/' . $id);
    }

    public function update(string $id): void
    {
        $id = (int) $id;

        // 404 d'abord, avant toute lecture ou validation
        $current = $this->orders->find($id);
        if ($current === null) {
            $this->reponse->erreur('Passage introuvable', 404);
            return;
        }

        $input = $this->readJson();
        if ($input === null) {
            return;
        }

        $result = $this->validate($input, $this->orders->lineIds($id), false);
        if ($result['errors'] !== []) {
            $this->validationError($result['errors']);
            return;
        }

        // Statut : vérifié AVANT d'écrire quoi que ce soit
        $newStatus    = is_string($input['status'] ?? null) ? $input['status'] : null;
        $changeStatus = $newStatus !== null && $newStatus !== (string) $current['status'];
        if ($changeStatus && !$this->orders->canChange((string) $current['status'], (string) $newStatus)) {
            $this->reponse->erreur('status : Changement de statut impossible.', 400);
            return;
        }

        $data = $result['data'];
        $this->orders->update($id, (int) $data['customer_id'], (string) $data['visit_date'], $data['lines']);

        // Pas de session dans l'API : l'auteur du changement est l'auteur du passage
        if ($changeStatus && !$this->orders->setStatus($id, (string) $newStatus, (int) $current['created_by'])) {
            $this->reponse->erreur('status : Changement de statut impossible.', 400);
            return;
        }

        $order = $this->orders->find($id);
        if ($order === null) {
            $this->reponse->erreur('Erreur interne du serveur', 500);
            return;
        }

        $this->reponse->ok(OrderPresenterV1::present($order));
    }

    public function destroy(string $id): void
    {
        if (!$this->orders->supprimer((int) $id)) {
            $this->reponse->erreur('Passage introuvable', 404);
            return;
        }

        $this->reponse->noContent();
    }

    /**
     * Décode le corps JSON. Renvoie null (après avoir répondu 400) si ce n'est pas un tableau.
     *
     * @return array<string,mixed>|null
     */
    private function readJson(): ?array
    {
        $data = Flight::json_decode($this->app->request()->getBody(), true);

        if (!is_array($data)) {
            $this->reponse->erreur('Corps JSON invalide', 400);
            return null;
        }

        return $data;
    }

    /**
     * @param array<string,mixed> $input
     * @param int[]               $allowedLineIds
     * @return array{data: array<string,mixed>, errors: array<string,string>}
     */
    private function validate(array $input, array $allowedLineIds, bool $withAuthor): array
    {
        $productIds = array_map('intval', array_column($this->orders->activeProducts(), 'id'));

        return $this->validator->validate(
            $input,
            fn(int $id): bool => $this->customers->find($id) !== null,
            static fn(int $id): bool => in_array($id, $productIds, true),
            $allowedLineIds,
            $withAuthor ? fn(int $id): bool => $this->users->find($id) !== null : null
        );
    }

    /**
     * Format v1 : seulement la première erreur, « champ : message ».
     *
     * @param array<string,string> $errors
     */
    private function validationError(array $errors): void
    {
        $field = (string) array_key_first($errors);

        $this->reponse->erreur($field . ' : ' . $errors[$field], 400);
    }
}