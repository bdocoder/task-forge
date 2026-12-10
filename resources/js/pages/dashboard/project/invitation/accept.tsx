import { router, usePage } from "@inertiajs/react";
import { useEffect } from "react";
import invitationRoutes from "@/wayfinder/routes/invitation";
import { App } from "@/wayfinder/types";

import Invitation = App.Models.Invitation;

export default function AcceptInvitation() {
	const {
		props: { invitation },
	} = usePage<{ invitation: Invitation }>();

	useEffect(() => {
		router.patch(
			`${invitationRoutes.accept(invitation.id).url}${window.location.search}`,
		);
	}, [invitation.id]);

	return null;
}
