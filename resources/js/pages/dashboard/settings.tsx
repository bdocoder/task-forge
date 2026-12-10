import { Form, Head, router, usePage } from "@inertiajs/react";
import {
	Alert,
	Button,
	PasswordInput,
	Stack,
	Text,
	TextInput,
	Title,
} from "@mantine/core";
import { useEffect, useState } from "react";
import settingsRoutes from "@/wayfinder/routes/settings";
import verificationRoutes from "@/wayfinder/routes/verification";
import type { App } from "@/wayfinder/types";

type SettingsPageProps = {
	user: App.Models.User;
	isTemporaryAccount: boolean;
	emailVerificationIsForChangedAddress: boolean;
	emailVerificationResendAfterSeconds: number;
};

export default function Settings() {
	const {
		props: {
			user,
			isTemporaryAccount,
			emailVerificationIsForChangedAddress,
			emailVerificationResendAfterSeconds,
		},
	} = usePage<SettingsPageProps>();
	const [secondsRemaining, setSecondsRemaining] = useState(
		emailVerificationResendAfterSeconds,
	);
	const [isSending, setIsSending] = useState(false);

	useEffect(() => {
		setSecondsRemaining(emailVerificationResendAfterSeconds);

		if (emailVerificationResendAfterSeconds === 0) {
			return;
		}

		const timer = window.setInterval(() => {
			setSecondsRemaining((remaining) => {
				if (remaining <= 1) {
					window.clearInterval(timer);
					return 0;
				}

				return remaining - 1;
			});
		}, 1000);

		return () => window.clearInterval(timer);
	}, [emailVerificationResendAfterSeconds]);

	return (
		<>
			<Head title="Settings" />

			<Stack gap="lg">
				<Title order={1}>Settings</Title>

				{(isTemporaryAccount || user.email_verified_at === null) && (
					<Alert
						color="yellow"
						title="Account update needed"
						data-test="account-attention"
					>
						<Stack align="flex-start" gap="sm">
							<Text>
								{isTemporaryAccount
									? "This is a temporary account. Change your name, email address, and password to use a permanent account."
									: emailVerificationIsForChangedAddress
										? `Your email address has changed. Check ${user.email} for a verification link to confirm it.`
										: `Verify your new account using the verification link sent to ${user.email}.`}
							</Text>
							{!isTemporaryAccount && user.email_verified_at === null && (
								<Button
									type="button"
									variant="default"
									color="gray"
									fullWidth={false}
									disabled={secondsRemaining > 0 || isSending}
									loading={isSending}
									onClick={() =>
										router.post(
											verificationRoutes.send().url,
											{},
											{
												onStart: () => setIsSending(true),
												onFinish: () => setIsSending(false),
											},
										)
									}
									data-test="resend-verification"
								>
									{secondsRemaining > 0
										? `Send again in ${Math.floor(secondsRemaining / 60)}:${(secondsRemaining % 60).toString().padStart(2, "0")}`
										: "Send verification email again"}
								</Button>
							)}
						</Stack>
					</Alert>
				)}

				<Form action={settingsRoutes.update().url} method="patch">
					{({ errors, processing }) => (
						<Stack>
							<TextInput
								name="name"
								label="Name"
								defaultValue={user.name}
								error={errors.name}
								autoComplete="name"
							/>
							<TextInput
								name="email"
								label="Email"
								type="email"
								defaultValue={user.email}
								error={errors.email}
								autoComplete="email"
							/>
							<PasswordInput
								name="password"
								label="New password"
								error={errors.password}
								autoComplete="new-password"
							/>
							<PasswordInput
								name="password_confirmation"
								label="Confirm new password"
								error={errors.password}
								autoComplete="new-password"
							/>
							<Button type="submit" loading={processing}>
								Save settings
							</Button>
						</Stack>
					)}
				</Form>
			</Stack>
		</>
	);
}
