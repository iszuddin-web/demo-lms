<?php

namespace App\Support;

/**
 * Deterministic demo data for the Phase 0 UI preview.
 *
 * Nothing in this class touches the database. It exists only so every
 * screen can be reviewed with content that tells one consistent story.
 */
final class PreviewData
{
    /**
     * The roles available in the preview switcher.
     *
     * @var array<string, string>
     */
    private const ROLES = [
        'student' => 'Student',
        'teacher' => 'Teacher',
        'admin' => 'Admin',
    ];

    /**
     * Slugs of the courses the demo student is enrolled in.
     *
     * @var list<string>
     */
    private const ENROLLED = [
        'getting-started-with-laravel',
        'javascript-fundamentals',
        'accessibility-in-practice',
    ];

    /**
     * Lesson titles per course slug.
     *
     * @var array<string, list<string>>
     */
    private const LESSON_TITLES = [
        'getting-started-with-laravel' => [
            'Why Laravel?',
            'Installing Laravel and Herd',
            'Routing and Controllers',
            'Blade Templates',
            'Eloquent Basics',
            'Validation and Forms',
            'Authentication with Fortify',
            'Deploying Your App',
        ],
        'modern-css-layouts' => [
            'Flexbox Foundations',
            'CSS Grid',
            'Responsive Layout Patterns',
            'Container Queries',
            'Modern CSS Color',
            'Layout Debugging',
        ],
        'javascript-fundamentals' => [
            'Variables and Types',
            'Functions and Scope',
            'Arrays and Objects',
            'DOM Basics',
            'Events',
            'Async and Promises',
            'Fetch and APIs',
            'Modules',
            'Error Handling',
            'Testing Your Code',
        ],
        'database-design-essentials' => [
            'Thinking in Tables',
            'Primary and Foreign Keys',
            'Normalization',
            'Indexes',
            'Migrations',
            'Query Performance',
            'Backups and Recovery',
        ],
        'accessibility-in-practice' => [
            'Why Accessibility Matters',
            'Semantic HTML',
            'Keyboard Navigation',
            'Color and Contrast',
            'Testing with Screen Readers',
        ],
        'intro-to-product-thinking' => [
            'What Is Product Thinking?',
            'Finding the Real Problem',
            'Prioritizing Work',
            'Measuring Outcomes',
        ],
    ];

    /**
     * Whether the temporary preview UI may be shown at all.
     *
     * The config flag is a kill switch on top of the environment check, so a
     * deployed copy can never expose the switcher or the demo data.
     */
    public static function enabled(): bool
    {
        return (bool) config('app.ui_preview', false)
            && (app()->isLocal() || app()->runningUnitTests());
    }

    /**
     * The role currently selected in the preview switcher.
     */
    public static function role(): string
    {
        if (! self::enabled()) {
            return 'student';
        }

        $role = session('preview_role', 'student');

        return is_string($role) && array_key_exists($role, self::ROLES) ? $role : 'student';
    }

    /**
     * Store the role chosen in the preview switcher.
     */
    public static function setRole(string $role): void
    {
        if (! array_key_exists($role, self::ROLES)) {
            return;
        }

        session(['preview_role' => $role]);
    }

    /**
     * @return array<string, string>
     */
    public static function roles(): array
    {
        return self::ROLES;
    }

    public static function is(string $role): bool
    {
        return self::role() === $role;
    }

    /**
     * The demo user acting for the selected preview role.
     *
     * @return array{name: string, email: string, role: string, joined: string, verified: bool, initials: string}
     */
    public static function currentUser(): array
    {
        return match (self::role()) {
            'teacher' => self::userByEmail('teacher@example.com'),
            'admin' => self::userByEmail('admin@example.com'),
            default => self::userByEmail('student@example.com'),
        };
    }

    /**
     * @return list<array{name: string, email: string, role: string, joined: string, verified: bool, initials: string}>
     */
    public static function users(): array
    {
        return [
            self::user('Dana Whitfield', 'admin@example.com', 'admin', 'Jan 12, 2026'),
            self::user('Maya Thompson', 'teacher@example.com', 'teacher', 'Feb 3, 2026'),
            self::user('Jonas Weber', 'jonas@example.com', 'teacher', 'Feb 9, 2026'),
            self::user('Priya Raman', 'priya@example.com', 'teacher', 'Mar 1, 2026'),
            self::user('Elena Rossi', 'elena@example.com', 'teacher', 'Mar 14, 2026'),
            self::user('Sam Okafor', 'sam@example.com', 'teacher', 'Mar 22, 2026'),
            self::user('Alex Morgan', 'student@example.com', 'student', 'Apr 2, 2026'),
            self::user('Jordan Lee', 'jordan@example.com', 'student', 'Apr 18, 2026', verified: false),
            self::user('Casey Nguyen', 'casey@example.com', 'student', 'May 5, 2026'),
        ];
    }

    /**
     * @return list<array{slug: string, title: string, description: string, teacher: string, teacher_email: string, category: string, color: string, lessons: int, students: int, updated_at: string}>
     */
    public static function courses(): array
    {
        return [
            [
                'slug' => 'getting-started-with-laravel',
                'title' => 'Getting Started with Laravel',
                'description' => 'Build your first Laravel application from scratch. Routing, Blade, Eloquent, and everything in between.',
                'teacher' => 'Maya Thompson',
                'teacher_email' => 'teacher@example.com',
                'category' => 'Backend',
                'color' => 'blue',
                'lessons' => 8,
                'students' => 142,
                'updated_at' => '2 days ago',
            ],
            [
                'slug' => 'modern-css-layouts',
                'title' => 'Modern CSS Layouts',
                'description' => 'Flexbox, Grid, container queries, and the layout patterns that hold up in real projects.',
                'teacher' => 'Jonas Weber',
                'teacher_email' => 'jonas@example.com',
                'category' => 'Frontend',
                'color' => 'sky',
                'lessons' => 6,
                'students' => 98,
                'updated_at' => '5 days ago',
            ],
            [
                'slug' => 'javascript-fundamentals',
                'title' => 'JavaScript Fundamentals',
                'description' => 'From variables to fetch: the core language skills every front-end developer needs.',
                'teacher' => 'Priya Raman',
                'teacher_email' => 'priya@example.com',
                'category' => 'Frontend',
                'color' => 'amber',
                'lessons' => 10,
                'students' => 231,
                'updated_at' => '1 week ago',
            ],
            [
                'slug' => 'database-design-essentials',
                'title' => 'Database Design Essentials',
                'description' => 'Model data with confidence. Keys, normalization, indexes, and migrations that age well.',
                'teacher' => 'Maya Thompson',
                'teacher_email' => 'teacher@example.com',
                'category' => 'Database',
                'color' => 'emerald',
                'lessons' => 7,
                'students' => 76,
                'updated_at' => '1 week ago',
            ],
            [
                'slug' => 'accessibility-in-practice',
                'title' => 'Accessibility in Practice',
                'description' => 'Semantic markup, keyboard support, and contrast — practical habits, not checkbox compliance.',
                'teacher' => 'Elena Rossi',
                'teacher_email' => 'elena@example.com',
                'category' => 'Design',
                'color' => 'teal',
                'lessons' => 5,
                'students' => 54,
                'updated_at' => '2 weeks ago',
            ],
            [
                'slug' => 'intro-to-product-thinking',
                'title' => 'Intro to Product Thinking',
                'description' => 'Find the real problem, prioritize the work that matters, and measure outcomes instead of output.',
                'teacher' => 'Sam Okafor',
                'teacher_email' => 'sam@example.com',
                'category' => 'Product',
                'color' => 'rose',
                'lessons' => 4,
                'students' => 31,
                'updated_at' => '3 weeks ago',
            ],
        ];
    }

    /**
     * @return array{slug: string, title: string, description: string, teacher: string, teacher_email: string, category: string, color: string, lessons: int, students: int, updated_at: string}|null
     */
    public static function course(string $slug): ?array
    {
        foreach (self::courses() as $course) {
            if ($course['slug'] === $slug) {
                return $course;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function enrolledSlugs(): array
    {
        return self::ENROLLED;
    }

    public static function isEnrolled(string $slug): bool
    {
        return in_array($slug, self::ENROLLED, true);
    }

    public static function ownsCourse(string $slug): bool
    {
        $course = self::course($slug);

        return self::role() === 'teacher'
            && $course !== null
            && $course['teacher'] === self::currentUser()['name'];
    }

    /**
     * @return list<array{slug: string, title: string, description: string, teacher: string, teacher_email: string, category: string, color: string, lessons: int, students: int, updated_at: string}>
     */
    public static function enrolledCourses(): array
    {
        return array_values(array_filter(
            self::courses(),
            fn (array $course): bool => self::isEnrolled($course['slug']),
        ));
    }

    /**
     * @return list<array{slug: string, title: string, description: string, teacher: string, teacher_email: string, category: string, color: string, lessons: int, students: int, updated_at: string}>
     */
    public static function taughtCourses(): array
    {
        return array_values(array_filter(
            self::courses(),
            fn (array $course): bool => $course['teacher'] === self::currentUser()['name'],
        ));
    }

    /**
     * @return list<array{id: int, title: string, position: int, duration: string, summary: string, body: string}>
     */
    public static function lessons(string $slug): array
    {
        $course = self::course($slug);
        $titles = self::LESSON_TITLES[$slug] ?? [];

        $lessons = [];

        foreach ($titles as $index => $title) {
            $position = $index + 1;

            $lessons[] = [
                'id' => $position,
                'title' => $title,
                'position' => $position,
                'duration' => self::duration($position),
                'summary' => self::summary($title, $course['title'] ?? 'this course'),
                'body' => self::body($title, $course['title'] ?? 'this course', $position),
            ];
        }

        return $lessons;
    }

    /**
     * @return array{id: int, title: string, position: int, duration: string, summary: string, body: string}|null
     */
    public static function lesson(string $slug, int $id): ?array
    {
        foreach (self::lessons($slug) as $lesson) {
            if ($lesson['id'] === $id) {
                return $lesson;
            }
        }

        return null;
    }

    /**
     * @return array{users: int, admins: int, teachers: int, students: int, courses: int, lessons: int, enrollments: int}
     */
    public static function stats(): array
    {
        $users = self::users();
        $courses = self::courses();

        return [
            'users' => count($users),
            'admins' => count(array_filter($users, fn (array $user): bool => $user['role'] === 'admin')),
            'teachers' => count(array_filter($users, fn (array $user): bool => $user['role'] === 'teacher')),
            'students' => count(array_filter($users, fn (array $user): bool => $user['role'] === 'student')),
            'courses' => count($courses),
            'lessons' => array_sum(array_column($courses, 'lessons')),
            'enrollments' => array_sum(array_column($courses, 'students')),
        ];
    }

    /**
     * @return list<array{name: string, email: string, role: string, joined: string, verified: bool, initials: string}>
     */
    public static function recentUsers(int $limit = 5): array
    {
        return array_slice(self::users(), 0, $limit);
    }

    /**
     * @return array{name: string, email: string, role: string, joined: string, verified: bool, initials: string}
     */
    private static function userByEmail(string $email): array
    {
        foreach (self::users() as $user) {
            if ($user['email'] === $email) {
                return $user;
            }
        }

        return self::user('Preview User', 'preview@example.com', 'student', 'Today');
    }

    /**
     * @return array{name: string, email: string, role: string, joined: string, verified: bool, initials: string}
     */
    private static function user(string $name, string $email, string $role, string $joined, bool $verified = true): array
    {
        $parts = explode(' ', trim($name));

        return [
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'joined' => $joined,
            'verified' => $verified,
            'initials' => strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[1] ?? '', 0, 1)),
        ];
    }

    private static function duration(int $position): string
    {
        return (4 + (($position * 3) % 11)).' min';
    }

    private static function summary(string $title, string $course): string
    {
        return 'A practical look at '.strtolower($title).' inside the '.$course.' course.';
    }

    private static function body(string $title, string $course, int $position): string
    {
        return implode("\n\n", [
            'Lesson '.$position.' of '.$course.'. In this lesson we look at '.strtolower($title).' and how it fits into the course project.',
            'We start with the essential ideas, then work through a small example you can follow along with. Each step is deliberately short so you can pause, try it yourself, and compare the result.',
            'By the end of the lesson you should be able to explain the concept in your own words and apply it to the project. The next lesson builds directly on what you practised here.',
            'Tip: keep the course project open in another window and change one thing at a time. Small, reversible steps make it much easier to understand what caused a result.',
        ]);
    }
}
