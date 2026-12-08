#!/usr/bin/env python3

from datetime import datetime, timezone
import json
import sys

CUSTOMERS = {
    "customer-a": {"id": 1, "name": "Alena Store"},
    "customer-b": {"id": 2, "name": "InnovaTech Solutions"},
    "customer-c": {"id": 3, "name": "EduConnect"},
}

ALLOWED_STATUSES = {"success", "failed"}


def parse_restic_summary(restic_file_path: str) -> dict | None:
    """Membaca file keluaran JSON Restic dan mengembalikan event ringkasan terakhir."""
    summary = None

    try:
        with open(restic_file_path, "r", encoding="utf-8") as file:
            for line in file:
                stripped = line.strip()
                if not stripped:
                    continue
                try:
                    event = json.loads(stripped)
                except json.JSONDecodeError:
                    continue

                if isinstance(event, dict) and event.get("message_type") == "summary":
                    summary = event
    except OSError:
        return None

    return summary


def main() -> int:
    if len(sys.argv) != 5:
        print("Penggunaan: script customer status file_restic file_hasil")
        return 1

    customer_key = sys.argv[1]
    status = sys.argv[2]
    restic_file = sys.argv[3]
    result_file = sys.argv[4]

    if customer_key not in CUSTOMERS:
        print("Identitas customer tidak dikenal.")
        return 1

    if status not in ALLOWED_STATUSES:
        print("Status backup tidak valid.")
        return 1

    customer = CUSTOMERS[customer_key]
    snapshot_id = None
    backup_size = 0

    if status == "success":
        summary = parse_restic_summary(restic_file)
        if not summary or not summary.get("snapshot_id"):
            status = "failed"
        else:
            snapshot_id = str(summary["snapshot_id"])
            backup_size = int(summary.get("total_bytes_processed") or 0)

    result = {
        "customer_id": customer["id"],
        "backup_name": customer["name"],
        "snapshot_id": snapshot_id,
        "status": status,
        "backup_size": backup_size,
        "created_at": datetime.now(timezone.utc).astimezone().isoformat(),
    }

    with open(result_file, "a", encoding="utf-8") as file:
        file.write(json.dumps(result, ensure_ascii=False) + "\n")

    print(json.dumps(result, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    sys.exit(main())
