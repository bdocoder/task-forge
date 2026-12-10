import {
	ActionIcon,
	Group,
	Pagination,
	Select,
	Table,
	Text,
} from "@mantine/core";
import { EyeIcon } from "@phosphor-icons/react";
import { formatDate } from "@/lib/project/ticket-formatting";
import { ticketTypeLabel } from "@/lib/project/ticket-options";
import type {
	PaginatedTickets,
	TicketFilterValues,
	TicketRow,
} from "@/lib/project/ticket-types";
import TicketStatusBadge from "./ticket-status-badge";

type TicketTableProps = {
	tickets: PaginatedTickets;
	filters: TicketFilterValues;
	visitTickets: (filters: TicketFilterValues, page?: number) => void;
	openTicket: (ticket: TicketRow) => void;
	perPageOptions: number[];
};

export default function TicketTable({
	tickets,
	filters,
	visitTickets,
	openTicket,
	perPageOptions,
}: TicketTableProps) {
	const firstTicket =
		tickets.total === 0 ? 0 : (tickets.current_page - 1) * tickets.per_page + 1;
	const lastTicket = Math.min(
		tickets.current_page * tickets.per_page,
		tickets.total,
	);

	return (
		<>
			{tickets.data.length === 0 ? (
				<Text c="dimmed">No tickets on this page.</Text>
			) : (
				<Table.ScrollContainer minWidth={800} type="native">
					<Table striped>
						<Table.Thead>
							<Table.Tr>
								<Table.Th>Title</Table.Th>
								<Table.Th>Type</Table.Th>
								<Table.Th>Status</Table.Th>
								<Table.Th>Author</Table.Th>
								<Table.Th>Assignee</Table.Th>
								<Table.Th>Created</Table.Th>
								<Table.Th aria-label="Actions" />
							</Table.Tr>
						</Table.Thead>
						<Table.Tbody>
							{tickets.data.map((ticket) => (
								<Table.Tr key={ticket.id}>
									<Table.Td>{ticket.title}</Table.Td>
									<Table.Td>{ticketTypeLabel(ticket.type)}</Table.Td>
									<Table.Td>
										<TicketStatusBadge status={ticket.status} />
									</Table.Td>
									<Table.Td>{ticket.author?.name ?? "Unknown"}</Table.Td>
									<Table.Td>{ticket.assignee?.name ?? "Unassigned"}</Table.Td>
									<Table.Td>{formatDate(ticket.created_at)}</Table.Td>
									<Table.Td>
										<ActionIcon
											aria-label={`View ${ticket.title}`}
											data-test={`view-ticket-${ticket.id}`}
											onClick={() => openTicket(ticket)}
											variant="transparent"
										>
											<EyeIcon />
										</ActionIcon>
									</Table.Td>
								</Table.Tr>
							))}
						</Table.Tbody>
					</Table>
				</Table.ScrollContainer>
			)}

			<Group justify="space-between" wrap="wrap">
				<Text c="dimmed" size="sm">
					Showing {firstTicket}–{lastTicket} of {tickets.total}
				</Text>
				<Group>
					<Select
						data={perPageOptions.map(String)}
						label="Per page"
						value={String(tickets.per_page)}
						w={100}
						onChange={(value) => {
							if (value !== null) {
								visitTickets({
									...filters,
									per_page: Number(value),
								});
							}
						}}
					/>
					{tickets.last_page > 1 && (
						<Pagination
							total={tickets.last_page}
							value={tickets.current_page}
							onChange={(page) => visitTickets(filters, page)}
						/>
					)}
				</Group>
			</Group>
		</>
	);
}
