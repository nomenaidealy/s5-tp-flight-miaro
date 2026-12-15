<?php

declare(strict_types=1);

namespace App\Api\V2;

use App\Api\Reponse;
use App\Model\CustomerModel;
use App\Model\OrderModel;
use App\Model\UserModel;
use App\Validation\OrderValidator;
use Flight;
use flight\Engine;

class OrderControllerV2
{
    private const VALID_STATUSES = ['open', 'done', 'paid', 'cancelled'];

    private Engine $app;
    private OrderModel $orders;
    private CustomerModel $customers;
    private UserModel $users;
    private OrderValidator $validator;
    private Reponse $reponse;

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
        $query  = (array) $this->app->request()->query->getData();
        $page   = max(1, (int) ($query['page'] ?? 1));
        $limite = max(1, min(100, (int) ($query['limite'] ?? 10)));
        $status = trim((string) ($query['status'] ?? $query['statut'] ?? ''));

        if ($status !== '' && !in_array($status, self::VALID_STATUSES, true)) {
            $this->reponse->erreurV2(
                'VALIDATION',
                'Paramètres de requête invalides.',
                400,
                ['status' => 'Statut autorisé : open, done, paid ou cancelled.']
            );
            return;
        }

        $result = $this->orders->search(
            ['q' => '', 'status' => $status, 'from' => '', 'to' => ''],
            'visit_date DESC',
            $page,
            $limite
        );

        $this->reponse->ok([
            'data' => array_map([OrderPresenterV2::class, 'present'], $result['items']),
            'meta' => [
                'page'   => (int) $result['page'],
                'limite' => $limite,
                'total'  => (int) $result['total'],
            ],
        ]);
    }

    public function show(string $id): void
    {
        $order = $this->orders->find((int) $id);
        if ($order === null) {
            $this->reponse->erreurV2('NOT_FOUND', 'Passage introuvable.', 404);
            return;
        }

        $this->reponse->ok(['data' => OrderPresenterV2::present($order)]);
    }

    public function store(): void
    {
        $input = $this->readJsonBody();
        if ($input === null) {
            return;
        }

        $result = $this->validateOrder($input, null, true);
        if ($result['errors'] !== []) {
            $this->reponse->erreurV2('VALIDATION', 'Données invalides.', 400, $this->renameDateError($result['errors']));
            return;
        }

        $data    = $result['data'];
        $id      = $this->orders->create(
            (int) $data['customer_id'],
            (int) $data['created_by'],
            (string) $data['visit_date'],
            $data['lines']
        );
        $created = $this->orders->find($id);

        $this->reponse->created(
            ['data' => $created !== null ? OrderPresenterV2::present($created) : []],
            '/api/v2/orders/' . $id
        );
    }

    public function update(string $id): void
    {
        $orderId = (int) $id;
        $order   = $this->orders->find($orderId);
        if ($order === null) {
            $this->reponse->erreurV2('NOT_FOUND', 'Passage introuvable.', 404);
            return;
        }

        $input = $this->readJsonBody();
        if ($input === null) {
            return;
        }

        $result = $this->validateOrder($input, $orderId, false);
        $errors = $result['errors'];

        $newStatus = null;
        if (array_key_exists('status', $input)) {
            if (!is_string($input['status'])) {
                $errors['status'] = 'Statut invalide.';
            } elseif ($input['status'] !== $order['status']) {
                if (!$this->orders->canChange((string) $order['status'], $input['status'])) {
                    $errors['status'] = 'Changement de statut impossible.';
                } else {
                    $newStatus = $input['status'];
                }
            }
        }

        if ($errors !== []) {
            $this->reponse->erreurV2('VALIDATION', 'Données invalides.', 400, $this->renameDateError($errors));
            return;
        }

        $data = $result['data'];
        $this->orders->update($orderId, (int) $data['customer_id'], (string) $data['visit_date'], $data['lines']);
        if ($newStatus !== null) {
            $this->orders->setStatus($orderId, $newStatus, (int) $order['created_by']);
        }

        $updated = $this->orders->find($orderId);
        $this->reponse->ok(['data' => $updated !== null ? OrderPresenterV2::present($updated) : []]);
    }

    public function destroy(string $id): void
    {
        if (!$this->orders->supprimer((int) $id)) {
            $this->reponse->erreurV2('NOT_FOUND', 'Passage introuvable.', 404);
            return;
        }

        $this->reponse->noContent();
    }

    /** @return array<string, mixed>|null */
    private function readJsonBody(): ?array
    {
        $decoded = Flight::json_decode($this->app->request()->getBody(), true);
        if (!is_array($decoded)) {
            $this->reponse->erreurV2('INVALID_JSON', 'Corps JSON invalide.', 400);
            return null;
        }

        if (!isset($decoded['visit_date']) && isset($decoded['date_visite'])) {
            $decoded['visit_date'] = $decoded['date_visite'];
        }

        return $decoded;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{data: array<string, mixed>, errors: array<string, string>}
     */
    private function validateOrder(array $input, ?int $orderId, bool $withAuthor): array
    {
        $productIds = array_map('intval', array_column($this->orders->activeProducts(), 'id'));
        if ($orderId !== null) {
            foreach ($this->orders->lines($orderId) as $line) {
                $pid = (int) $line['product_id'];
                if (!in_array($pid, $productIds, true)) {
                    $productIds[] = $pid;
                }
            }
        }

        /** @var array{data: array<string, mixed>, errors: array<string, string>} $result */
        $result = $this->validator->validate(
            $input,
            fn(int $customerId): bool => $this->customers->find($customerId) !== null,
            static fn(int $productId): bool => in_array($productId, $productIds, true),
            $orderId === null ? [] : $this->orders->lineIds($orderId),
            $withAuthor ? fn(int $userId): bool => $this->users->find($userId) !== null : null
        );

        return $result;
    }

    /**
     * @param array<string, string> $errors
     * @return array<string, string>
     */
    private function renameDateError(array $errors): array
    {
        if (isset($errors['visit_date'])) {
            $errors['date_visite'] = $errors['visit_date'];
            unset($errors['visit_date']);
        }

        return $errors;
    }
}
