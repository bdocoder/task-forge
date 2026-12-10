import { DataList } from "@mantine/core";
import { formatDate } from "@/lib/project/ticket-formatting";
import type { TicketRow } from "@/lib/project/ticket-types";

export default function TicketDataList({ ticket }: { ticket: TicketRow }) {
	return (
		<DataList orientation="vertical" gap="md">
			<DataList.Item>
				<DataList.ItemLabel>Description</DataList.ItemLabel>
				<DataList.ItemValue className="whitespace-pre-wrap">
					{ticket.description || "No description provided."}
				</DataList.ItemValue>
			</DataList.Item>
			<DataList.Item>
				<DataList.ItemLabel>Author</DataList.ItemLabel>
				<DataList.ItemValue>
					{ticket.author?.name ?? "Unknown"}
				</DataList.ItemValue>
			</DataList.Item>
			<DataList.Item>
				<DataList.ItemLabel>Assignee</DataList.ItemLabel>
				<DataList.ItemValue>
					{ticket.assignee?.name ?? "Unassigned"}
				</DataList.ItemValue>
			</DataList.Item>
			<DataList.Item>
				<DataList.ItemLabel>Created</DataList.ItemLabel>
				<DataList.ItemValue>{formatDate(ticket.created_at)}</DataList.ItemValue>
			</DataList.Item>
			<DataList.Item>
				<DataList.ItemLabel>Updated</DataList.ItemLabel>
				<DataList.ItemValue>{formatDate(ticket.updated_at)}</DataList.ItemValue>
			</DataList.Item>
			{ticket.resolved_at !== null && (
				<DataList.Item>
					<DataList.ItemLabel>Resolved</DataList.ItemLabel>
					<DataList.ItemValue>
						{formatDate(ticket.resolved_at)}
					</DataList.ItemValue>
				</DataList.Item>
			)}
		</DataList>
	);
}
