<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;

class Greeting
{
    /**
     * @return array{title: string, message: string}
     */
    public static function for(?string $fullName, DateTimeInterface $now): array
    {
        $name = $fullName === null ? null : explode(' ', trim($fullName))[0];
        $name = $name === '' ? null : $name;
        $personalize = static fn (string $title): string => $name ? "{$title}, {$name}" : $title;
        $date = DateTimeImmutable::createFromInterface($now);
        $hour = (int) $date->format('G');

        $hello = match (true) {
            $hour >= 5 && $hour < 12 => 'Buenos días',
            $hour >= 12 && $hour < 19 => 'Buenas tardes',
            default => 'Buenas noches',
        };

        // Fechas fijas (mes-día). Agrega aquí las tuyas, como el aniversario de la empresa.
        $special = [
            '01-01' => ['Feliz Año Nuevo', 'Que este año empiece con buenas noticias.'],
            '02-14' => ['Feliz Día de la Amistad', 'Buen momento para agradecer al equipo.'],
            '03-08' => ['Hoy es el Día de la Mujer', 'Un reconocimiento a todas las mujeres del equipo.'],
            '05-01' => ['Feliz Día del Trabajo', 'Hoy también toca descansar.'],
            '06-07' => [$hello, 'Hoy se conmemora el Día de la Bandera.'],
            '06-29' => [$hello, 'Hoy es feriado por San Pedro y San Pablo.'],
            '07-28' => ['Felices Fiestas Patrias', '¡Viva el Perú!'],
            '07-29' => ['Felices Fiestas Patrias', 'Que disfrutes el feriado.'],
            '08-30' => [$hello, 'Hoy es feriado por Santa Rosa de Lima.'],
            '10-08' => [$hello, 'Hoy se conmemora el Combate de Angamos.'],
            '10-31' => ['Feliz Día de la Canción Criolla', 'Hoy suena un buen vals.'],
            '12-08' => [$hello, 'Hoy es feriado por la Inmaculada Concepción.'],
            '12-24' => ['Feliz Nochebuena', 'Cierra tus pendientes y ve a celebrar.'],
            '12-25' => ['Feliz Navidad', 'Que la pases muy bien con los tuyos.'],
            '12-31' => ['Último día del año', 'Gracias por todo lo avanzado.'],
        ];

        if (isset($special[$date->format('m-d')])) {
            [$title, $message] = $special[$date->format('m-d')];

            return ['title' => $personalize($title), 'message' => $message];
        }

        $year = $date->format('Y');

        if ($date->format('m-d') === $date->modify("second sunday of may {$year}")->format('m-d')) {
            return ['title' => $personalize($hello), 'message' => 'Hoy es el Día de la Madre.'];
        }

        if ($date->format('m-d') === $date->modify("third sunday of june {$year}")->format('m-d')) {
            return ['title' => $personalize($hello), 'message' => 'Hoy es el Día del Padre.'];
        }

        $phrases = match ((int) $date->format('N')) {
            1 => ['Arranca una nueva semana.', 'Buen lunes. Vamos paso a paso.'],
            2 => ['La semana ya tomó ritmo.', 'Buen martes para avanzar pendientes.'],
            3 => ['Ya estamos a mitad de semana.', 'Buen miércoles. Sigue así.'],
            4 => ['Falta poco para el viernes.', 'Buen jueves para adelantar trabajo.'],
            5 => ['Por fin es viernes.', 'Buen día para cerrar la semana.'],
            default => ['Que tengas un buen fin de semana.', 'No te olvides de descansar.'],
        };

        // Cambia cada semana y se mantiene igual durante el día.
        return ['title' => $personalize($hello), 'message' => $phrases[(int) $date->format('W') % 2]];
    }
}
