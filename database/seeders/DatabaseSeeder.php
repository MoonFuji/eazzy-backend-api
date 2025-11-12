<?php
namespace Database\Seeders;

use App\Models\Lesson;
use App\Models\LessonResource;
use App\Models\Module;
use App\Models\Offer;
use App\Models\Quiz;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'full_name'         => 'Test Admin',
                'password'          => 'password',
                'role'              => User::ROLE_ADMIN,
                'email_verified_at' => now(),
                'is_active'         => true,
            ]
        );

        $professor = User::query()->updateOrCreate(
            ['email' => 'professor@example.com'],
            [
                'full_name'         => 'Test Professor',
                'password'          => 'password',
                'role'              => User::ROLE_PROFESSOR,
                'email_verified_at' => now(),
                'is_active'         => true,
            ]
        );

        $student = User::query()->updateOrCreate(
            ['email' => 'student@example.com'],
            [
                'full_name'         => 'Test Student',
                'password'          => 'password',
                'role'              => User::ROLE_STUDENT,
                'email_verified_at' => now(),
                'is_active'         => true,
            ]
        );

        $this->seedFirstYearProgram();

        Module::factory()
            ->count(4)
            ->state(function () {
                $level = fake()->randomElement(['second_year', 'third_year', 'adult_learning']);

                return [
                    'level'        => $level,
                    'semester'     => fake()->randomElement([Offer::SEMESTER_FIRST, Offer::SEMESTER_SECOND]),
                    'is_published' => true,
                    'published_at' => now()->subDays(fake()->numberBetween(15, 150)),
                ];
            })
            ->has(
                Lesson::factory()
                    ->count(3)
                    ->state(fn() => [
                        'is_published' => true,
                        'published_at' => now()->subDays(fake()->numberBetween(5, 90)),
                        'order_index'  => fake()->numberBetween(1, 30),
                    ])
                    ->has(
                        Quiz::factory()
                            ->published()
                            ->has(
                                QuizQuestion::factory()
                                    ->count(3)
                                    ->has(QuizOption::factory()->count(4), 'options'),
                                'questions'
                            ),
                        'quiz'
                    )
                    ->has(LessonResource::factory()->count(2), 'resources'),
                'lessons'
            )
            ->create()
            ->each(function (Module $module): void {
                $this->syncModuleOffers($module);
            });

        $this->command?->info('Seeded users: ' . implode(', ', [$admin->email, $professor->email, $student->email]));
    }

    private function seedFirstYearProgram(): void
    {
        $moduleDefinitions = [
            Offer::SEMESTER_FIRST  => [
                [
                    'title'       => 'Financial Foundations 101',
                    'subtitle'    => 'Build strong personal finance habits',
                    'description' => 'Understand money mindsets, set goals, and create a roadmap for your first academic year.',
                    'tags'        => ['finance', 'fundamentals', 'mindset'],
                    'duration'    => 180,
                ],
                [
                    'title'       => 'Smart Budgeting Workshop',
                    'subtitle'    => 'Track, plan, and optimise monthly spending',
                    'description' => 'Hands-on budgeting exercises covering allowances, living expenses, and campus life essentials.',
                    'tags'        => ['budgeting', 'planning', 'tools'],
                    'duration'    => 150,
                ],
                [
                    'title'       => 'Savings Strategies for Students',
                    'subtitle'    => 'Automate and grow an emergency cushion',
                    'description' => 'Discover practical saving tactics tailored for first-year students, including micro-saving challenges.',
                    'tags'        => ['savings', 'habits'],
                    'duration'    => 120,
                ],
                [
                    'title'       => 'Credit and Borrowing Essentials',
                    'subtitle'    => 'Navigate loans and responsible credit use',
                    'description' => 'Learn how credit scores work, compare loan products, and avoid common borrowing pitfalls.',
                    'tags'        => ['credit', 'borrowing'],
                    'duration'    => 165,
                ],
                [
                    'title'       => 'Financial Tools Bootcamp',
                    'subtitle'    => 'Leverage digital tools to manage cash flow',
                    'description' => 'Explore apps and spreadsheets that simplify tracking expenses, goals, and reminders.',
                    'tags'        => ['tools', 'productivity'],
                    'duration'    => 135,
                ],
            ],
            Offer::SEMESTER_SECOND => [
                [
                    'title'       => 'Investing Basics for New Earners',
                    'subtitle'    => 'Grow wealth safely from day one',
                    'description' => 'Break down investment vehicles, risk profiles, and campus-friendly investing programs.',
                    'tags'        => ['investing', 'wealth'],
                    'duration'    => 195,
                ],
                [
                    'title'       => 'Risk Management and Insurance',
                    'subtitle'    => 'Protect your plans from unexpected events',
                    'description' => 'Evaluate insurance needs, compare student policies, and build contingency plans.',
                    'tags'        => ['risk', 'insurance'],
                    'duration'    => 140,
                ],
                [
                    'title'       => 'Financial Planning Studio',
                    'subtitle'    => 'Create a personalised one-year roadmap',
                    'description' => 'Work through guided templates to align academic, financial, and career goals.',
                    'tags'        => ['planning', 'roadmap'],
                    'duration'    => 210,
                ],
                [
                    'title'       => 'Taxes and Compliance Basics',
                    'subtitle'    => 'Stay on top of filings and allowances',
                    'description' => 'Demystify tax forms, deductions, and compliance requirements relevant to students.',
                    'tags'        => ['taxes', 'compliance'],
                    'duration'    => 160,
                ],
                [
                    'title'       => 'Entrepreneurial Finance Launchpad',
                    'subtitle'    => 'Turn ideas into sustainable ventures',
                    'description' => 'Model cash flows, pitch to micro-funders, and manage revenue streams for campus startups.',
                    'tags'        => ['entrepreneurship', 'cashflow'],
                    'duration'    => 200,
                ],
            ],
        ];

        $orderIndex = 1;

        foreach ($moduleDefinitions as $semester => $modules) {
            foreach ($modules as $definition) {
                $module = Module::factory()
                    ->has(
                        Lesson::factory()
                            ->count(4)
                            ->state(fn() => [
                                'is_published' => true,
                                'published_at' => now()->subDays(fake()->numberBetween(5, 75)),
                                'order_index'  => fake()->numberBetween(1, 40),
                            ])
                            ->has(
                                Quiz::factory()
                                    ->published()
                                    ->has(
                                        QuizQuestion::factory()
                                            ->count(3)
                                            ->has(QuizOption::factory()->count(4), 'options'),
                                        'questions'
                                    ),
                                'quiz'
                            )
                            ->has(LessonResource::factory()->count(2), 'resources'),
                        'lessons'
                    )
                    ->create([
                        'title'                      => $definition['title'],
                        'slug'                       => Str::slug($definition['title'] . '-' . $semester),
                        'subtitle'                   => $definition['subtitle'],
                        'description'                => $definition['description'],
                        'level'                      => 'first_year',
                        'semester'                   => $semester,
                        'tags'                       => $definition['tags'],
                        'estimated_duration_minutes' => $definition['duration'],
                        'thumbnail_url'              => sprintf('https://cdn.example.com/modules/%s.jpg', Str::slug($definition['title'])),
                        'order_index'                => $orderIndex++,
                        'is_published'               => true,
                        'published_at'               => now()->subDays(fake()->numberBetween(10, 180)),
                    ]);

                $this->syncModuleOffers($module, 18000, 32000);
            }
        }
    }

    private function syncModuleOffers(Module $module, ?int $semesterPriceCents = null, ?int $annualPriceCents = null): void
    {
        $level    = $module->level;
        $semester = $module->semester;

        if (! $level) {
            return;
        }

        $levelLabel    = ucfirst(str_replace('_', ' ', $level));
        $semesterLabel = $semester ? ucfirst($semester) : null;

        if ($semester) {
            $semesterPayload = [
                'name' => sprintf('%s - %s Semester', $levelLabel, $semesterLabel),
            ];

            if ($semesterPriceCents !== null) {
                $semesterPayload['price_cents'] = $semesterPriceCents;
            }

            $semesterOffer = Offer::updateOrCreate(
                [
                    'level'      => $level,
                    'offer_type' => Offer::TYPE_SEMESTER,
                    'semester'   => $semester,
                ],
                $semesterPayload
            );

            $module->offers()->syncWithoutDetaching([$semesterOffer->id]);
        }

        $annualPayload = [
            'name' => sprintf('%s - Annual', $levelLabel),
        ];

        if ($annualPriceCents !== null) {
            $annualPayload['price_cents'] = $annualPriceCents;
        }

        $annualOffer = Offer::updateOrCreate(
            [
                'level'      => $level,
                'offer_type' => Offer::TYPE_ANNUAL,
            ],
            $annualPayload
        );

        $module->offers()->syncWithoutDetaching([$annualOffer->id]);
    }
}
