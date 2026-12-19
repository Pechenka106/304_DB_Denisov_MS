<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pdo = createDatabaseConnection();
$services = fetchAllServices($pdo);
$clients = fetchAllClients($pdo);
$errors = [];
$isSuccess = isset($_GET['success']) && $_GET['success'] === '1';

$selectedServiceId = parsePositiveInt($_POST['service_id'] ?? null);
$selectedMasterId = parsePositiveInt($_POST['master_id'] ?? null);
$selectedDate = trim((string) ($_POST['appointment_date'] ?? ''));
$selectedTime = trim((string) ($_POST['start_time'] ?? ''));
$clientMode = ($_POST['client_mode'] ?? 'existing') === 'new' ? 'new' : 'existing';
$selectedClientId = parsePositiveInt($_POST['client_id'] ?? null);
$newClientName = trim((string) ($_POST['client_name'] ?? ''));
$newClientPhone = trim((string) ($_POST['client_phone'] ?? ''));
$newClientGender = trim((string) ($_POST['client_gender'] ?? 'мужской'));

$compatibleMasters = [];
$availableSlotsByDate = [];

if ($selectedServiceId !== null) {
    $selectedService = findServiceById($pdo, $selectedServiceId);
    if ($selectedService !== null) {
        $compatibleMasters = fetchCompatibleActiveMasters($pdo, (string) $selectedService['gender']);
        if ($selectedMasterId !== null) {
            $masterIds = array_column($compatibleMasters, 'id');
            if (in_array($selectedMasterId, array_map('intval', $masterIds), true)) {
                $availableSlotsByDate = fetchAvailableSlotsByMaster(
                    $pdo,
                    $selectedMasterId,
                    (int) $selectedService['duration_minutes']
                );
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service = $selectedServiceId !== null ? findServiceById($pdo, $selectedServiceId) : null;
    if ($service === null) {
        $errors[] = 'Выберите услугу.';
    }

    $master = $selectedMasterId !== null ? findMasterById($pdo, $selectedMasterId) : null;
    if ($master === null || $master['status'] !== 'работает') {
        $errors[] = 'Выберите действующего мастера.';
    } elseif ($service !== null) {
        $compatibleIds = array_map('intval', array_column($compatibleMasters, 'id'));
        if (!in_array($selectedMasterId, $compatibleIds, true)) {
            $errors[] = 'Выбранный мастер не оказывает данную услугу.';
        }
    }

    if ($selectedDate === '' || $selectedTime === '') {
        $errors[] = 'Выберите доступные дату и время записи.';
    } elseif (!isset($availableSlotsByDate[$selectedDate]) || !in_array($selectedTime, $availableSlotsByDate[$selectedDate], true)) {
        $errors[] = 'Выбранное время недоступно. Пожалуйста, выберите другой слот.';
    }

    $existingClientId = null;
    $newClientData = null;

    if ($clientMode === 'existing') {
        if ($selectedClientId === null || findClientById($pdo, $selectedClientId) === null) {
            $errors[] = 'Выберите существующего клиента.';
        } else {
            $existingClientId = $selectedClientId;
        }
    } else {
        if ($newClientName === '') {
            $errors[] = 'Укажите ФИО нового клиента.';
        }
        if ($newClientPhone === '') {
            $errors[] = 'Укажите телефон нового клиента.';
        } elseif (isClientPhoneTaken($pdo, $newClientPhone)) {
            $errors[] = 'Клиент с таким телефоном уже существует. Выберите его из списка.';
        }
        if (!in_array($newClientGender, ALLOWED_CLIENT_GENDERS, true)) {
            $errors[] = 'Выберите корректный пол клиента.';
        }

        if ($errors === []) {
            $newClientData = [
                'name' => $newClientName,
                'phone' => $newClientPhone,
                'gender' => $newClientGender,
            ];
        }
    }

    if ($errors === []) {
        createAppointment(
            $pdo,
            $existingClientId,
            $newClientData,
            $selectedMasterId,
            $selectedServiceId,
            $selectedDate,
            $selectedTime
        );
        redirectTo('appointment_form.php?success=1');
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Предварительная запись к мастеру</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="top-nav">
        <a class="btn" href="index.php">← Назад к списку мастеров</a>
    </div>

    <h1>Предварительная запись к мастеру</h1>

    <?php if ($isSuccess): ?>
        <div class="alert-success">Предварительная запись успешно создана!</div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div class="alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= escapeHtml($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form class="card" method="post" action="">
        <h2>1. Выбор услуги, мастера и времени</h2>

        <div class="form-group">
            <label for="service_id">Услуга *</label>
            <select id="service_id" name="service_id" required>
                <option value="">-- Выберите услугу --</option>
                <?php foreach ($services as $service): ?>
                    <option value="<?= escapeHtml((string) $service['id']) ?>"<?= $selectedServiceId === (int) $service['id'] ? ' selected' : '' ?>>
                        <?= escapeHtml((string) $service['name']) ?> (<?= escapeHtml((string) $service['gender']) ?>, <?= escapeHtml((string) $service['duration_minutes']) ?> мин., <?= escapeHtml(formatPrice($service['price'])) ?> руб.)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="master_id">Мастер *</label>
            <select id="master_id" name="master_id" required<?= $selectedServiceId === null ? ' disabled' : '' ?>>
                <option value="">-- Сначала выберите услугу --</option>
                <?php foreach ($compatibleMasters as $master): ?>
                    <option value="<?= escapeHtml((string) $master['id']) ?>"<?= $selectedMasterId === (int) $master['id'] ? ' selected' : '' ?>>
                        <?= escapeHtml((string) $master['name']) ?> (<?= escapeHtml((string) $master['specialization']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="appointment_date">Доступная дата *</label>
            <select id="appointment_date" name="appointment_date" required<?= $availableSlotsByDate === [] ? ' disabled' : '' ?>>
                <option value="">-- Сначала выберите мастера --</option>
                <?php foreach (array_keys($availableSlotsByDate) as $dateOption): ?>
                    <option value="<?= escapeHtml($dateOption) ?>"<?= $selectedDate === $dateOption ? ' selected' : '' ?>>
                        <?= escapeHtml($dateOption) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="start_time">Доступное время (шаг 30 мин.) *</label>
            <select id="start_time" name="start_time" required<?= ($selectedDate === '' || !isset($availableSlotsByDate[$selectedDate])) ? ' disabled' : '' ?>>
                <option value="">-- Сначала выберите дату --</option>
                <?php if ($selectedDate !== '' && isset($availableSlotsByDate[$selectedDate])): ?>
                    <?php foreach ($availableSlotsByDate[$selectedDate] as $slotOption): ?>
                        <option value="<?= escapeHtml($slotOption) ?>"<?= $selectedTime === $slotOption ? ' selected' : '' ?>>
                            <?= escapeHtml($slotOption) ?>
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        </div>

        <h2>2. Данные клиента</h2>

        <div class="radio-group">
            <label>
                <input type="radio" name="client_mode" value="existing"<?= $clientMode === 'existing' ? ' checked' : '' ?>>
                Выбрать существующего клиента
            </label>
            <label>
                <input type="radio" name="client_mode" value="new"<?= $clientMode === 'new' ? ' checked' : '' ?>>
                Добавить нового клиента
            </label>
        </div>

        <div id="existing-client-block" class="<?= $clientMode === 'existing' ? '' : 'hidden' ?>">
            <div class="form-group">
                <label for="client_id">Клиент *</label>
                <select id="client_id" name="client_id"<?= $clientMode === 'existing' ? ' required' : '' ?>>
                    <option value="">-- Выберите клиента --</option>
                    <?php foreach ($clients as $client): ?>
                        <option value="<?= escapeHtml((string) $client['id']) ?>"<?= $selectedClientId === (int) $client['id'] ? ' selected' : '' ?>>
                            <?= escapeHtml((string) $client['name']) ?> (<?= escapeHtml((string) $client['phone']) ?>, <?= escapeHtml((string) $client['gender']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div id="new-client-block" class="<?= $clientMode === 'new' ? '' : 'hidden' ?>">
            <div class="form-group">
                <label for="client_name">ФИО клиента *</label>
                <input type="text" id="client_name" name="client_name" value="<?= escapeHtml($newClientName) ?>"<?= $clientMode === 'new' ? ' required' : '' ?>>
            </div>
            <div class="form-group">
                <label for="client_phone">Телефон клиента *</label>
                <input type="text" id="client_phone" name="client_phone" placeholder="+79170000000" value="<?= escapeHtml($newClientPhone) ?>"<?= $clientMode === 'new' ? ' required' : '' ?>>
            </div>
            <div class="form-group">
                <label for="client_gender">Пол клиента *</label>
                <select id="client_gender" name="client_gender"<?= $clientMode === 'new' ? ' required' : '' ?>>
                    <?php foreach (ALLOWED_CLIENT_GENDERS as $genderOption): ?>
                        <option value="<?= escapeHtml($genderOption) ?>"<?= $newClientGender === $genderOption ? ' selected' : '' ?>>
                            <?= escapeHtml($genderOption) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <button class="btn btn-primary" type="submit">Записать клиента</button>
        <a class="btn" href="index.php">Отмена</a>
    </form>

    <script>
        (function () {
            const serviceSelect = document.getElementById('service_id');
            const masterSelect = document.getElementById('master_id');
            const dateSelect = document.getElementById('appointment_date');
            const timeSelect = document.getElementById('start_time');
            const existingBlock = document.getElementById('existing-client-block');
            const newBlock = document.getElementById('new-client-block');
            const clientSelect = document.getElementById('client_id');
            const clientNameInput = document.getElementById('client_name');
            const clientPhoneInput = document.getElementById('client_phone');
            const clientGenderSelect = document.getElementById('client_gender');
            const modeRadios = document.querySelectorAll('input[name="client_mode"]');

            let slotsCache = <?= json_encode($availableSlotsByDate === [] ? new stdClass() : $availableSlotsByDate, JSON_UNESCAPED_UNICODE) ?>;

            function resetSelect(selectElement, placeholderText, disabled) {
                selectElement.innerHTML = '';
                const option = document.createElement('option');
                option.value = '';
                option.textContent = placeholderText;
                selectElement.appendChild(option);
                selectElement.disabled = disabled;
            }

            function populateTimesForDate(dateValue) {
                const slots = slotsCache[dateValue] || [];
                if (slots.length === 0) {
                    resetSelect(timeSelect, '-- Нет свободного времени --', true);
                    return;
                }
                resetSelect(timeSelect, '-- Выберите время --', false);
                slots.forEach(function (slot) {
                    const option = document.createElement('option');
                    option.value = slot;
                    option.textContent = slot;
                    timeSelect.appendChild(option);
                });
            }

            serviceSelect.addEventListener('change', async function () {
                const serviceId = serviceSelect.value;
                slotsCache = {};
                resetSelect(dateSelect, '-- Сначала выберите мастера --', true);
                resetSelect(timeSelect, '-- Сначала выберите дату --', true);

                if (!serviceId) {
                    resetSelect(masterSelect, '-- Сначала выберите услугу --', true);
                    return;
                }

                resetSelect(masterSelect, 'Загрузка мастеров...', true);
                const response = await fetch('appointment_api.php?action=masters&service_id=' + encodeURIComponent(serviceId));
                const data = await response.json();
                const masters = data.masters || [];

                if (masters.length === 0) {
                    resetSelect(masterSelect, '-- Нет подходящих мастеров --', true);
                    return;
                }

                resetSelect(masterSelect, '-- Выберите мастера --', false);
                masters.forEach(function (master) {
                    const option = document.createElement('option');
                    option.value = String(master.id);
                    option.textContent = master.name + ' (' + master.specialization + ')';
                    masterSelect.appendChild(option);
                });
            });

            masterSelect.addEventListener('change', async function () {
                const serviceId = serviceSelect.value;
                const masterId = masterSelect.value;
                slotsCache = {};
                resetSelect(timeSelect, '-- Сначала выберите дату --', true);

                if (!serviceId || !masterId) {
                    resetSelect(dateSelect, '-- Сначала выберите мастера --', true);
                    return;
                }

                resetSelect(dateSelect, 'Загрузка графика...', true);
                const response = await fetch(
                    'appointment_api.php?action=slots&service_id=' + encodeURIComponent(serviceId)
                    + '&master_id=' + encodeURIComponent(masterId)
                );
                const data = await response.json();
                slotsCache = data.slotsByDate || {};
                const dates = Object.keys(slotsCache);

                if (dates.length === 0) {
                    resetSelect(dateSelect, '-- Нет свободных дат --', true);
                    return;
                }

                resetSelect(dateSelect, '-- Выберите дату --', false);
                dates.forEach(function (dateValue) {
                    const option = document.createElement('option');
                    option.value = dateValue;
                    option.textContent = dateValue;
                    dateSelect.appendChild(option);
                });
            });

            dateSelect.addEventListener('change', function () {
                const dateValue = dateSelect.value;
                if (!dateValue) {
                    resetSelect(timeSelect, '-- Сначала выберите дату --', true);
                    return;
                }
                populateTimesForDate(dateValue);
            });

            function syncClientMode() {
                const selected = document.querySelector('input[name="client_mode"]:checked');
                const isNew = selected && selected.value === 'new';

                existingBlock.classList.toggle('hidden', isNew);
                newBlock.classList.toggle('hidden', !isNew);
                clientSelect.required = !isNew;
                clientNameInput.required = isNew;
                clientPhoneInput.required = isNew;
                clientGenderSelect.required = isNew;
            }

            modeRadios.forEach(function (radio) {
                radio.addEventListener('change', syncClientMode);
            });
        })();
    </script>
</body>
</html>
