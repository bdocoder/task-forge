import { Head, Link, usePage } from "@inertiajs/react";
import { Button, Group, Stack, Text, Title } from "@mantine/core";
import { GithubLogoIcon } from "@phosphor-icons/react";
import routes from "@/wayfinder/routes";

export default function Home() {
	const {
		props: { user },
	} = usePage();
	const appName = import.meta.env.VITE_APP_NAME;
	const callToAction = user
		? { href: routes.dashboard().url, label: "Go to dashboard" }
		: { href: routes.login().url, label: "Log in" };

	return (
		<>
			<Head title={appName} />

			<Stack gap="md" className="mx-auto w-full max-w-2xl py-16">
				<Title order={1}>{appName}</Title>
				<Text size="lg">
					A simple place to organize projects, track tickets, and keep work
					moving.
				</Text>
				<Text c="dimmed">
					{appName} is a side project, built to make project work a little
					clearer.
				</Text>

				<Group gap="md" mt="sm">
					<Button
						component={Link}
						href={callToAction.href}
						data-test="home-primary-cta"
					>
						{callToAction.label}
					</Button>
					<a
						href="https://github.com/bdocoder/task-forge"
						target="_blank"
						rel="noreferrer"
						data-test="home-github-link"
						className="inline-flex items-center gap-2 text-sm font-medium text-indigo-700 hover:text-indigo-900"
					>
						<GithubLogoIcon size={18} />
						GitHub repo
					</a>
				</Group>
			</Stack>
		</>
	);
}
