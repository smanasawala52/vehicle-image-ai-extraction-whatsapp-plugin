from fastapi import FastAPI
from pydantic import BaseModel
from typing import List, Optional

app = FastAPI(title="PAD Vehicle AI Microservice", version="0.1.0")

class Attachment(BaseModel):
    id: int
    url: Optional[str] = None
    role: Optional[str] = None

class Job(BaseModel):
    post_id: int
    session_id: Optional[str] = None
    attachments: List[Attachment]

class Result(BaseModel):
    status: str
    data: dict

@app.post("/process", response_model=Result)
async def process(job: Job):
    # TODO: implement real AI pipeline
    # Return stubbed structured output
    return Result(status="completed", data={
        "make": None,
        "model": None,
        "year": None,
        "color": None,
        "mileage": None,
        "features": [],
        "damage": [],
        "title": None,
        "description": None,
        "price_suggestion": None,
        "confidence": {}
    })
