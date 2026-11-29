import datetime
import json
import os
import uuid

import boto3

table = boto3.resource("dynamodb").Table(os.environ["TABLE_NAME"])
s3 = boto3.client("s3")
BUCKET = os.environ["BUCKET"]


def handler(event, context):
    saved = []
    for record in event.get("Records", []):
        raw = record["Sns"]["Message"]
        try:
            msg = json.loads(raw)
        except ValueError:
            msg = {"AlarmName": "manual-message", "NewStateReason": raw}

        now = datetime.datetime.now(datetime.timezone.utc)
        incident_id = str(uuid.uuid4())
        incident = {
            "id": incident_id,
            "timestamp": now.isoformat(),
            "alarm": msg.get("AlarmName", "unknown"),
            "state": msg.get("NewStateValue", "UNKNOWN"),
            "reason": msg.get("NewStateReason", ""),
            "region": msg.get("Region", ""),
            "source": "cloudwatch-sns",
        }

        table.put_item(Item=incident)
        s3.put_object(
            Bucket=BUCKET,
            Key=f"incidents/{now:%Y/%m/%d}/{incident_id}.json",
            Body=json.dumps(incident, indent=2).encode(),
            ContentType="application/json",
        )
        saved.append(incident_id)

    return {"saved": saved}
