<?
NameSpace WLib\UnitTest\Plan;

Class T_RunState
{
  Var $Context    ;
  Var $Assert     ;
  Var $OldContext ;
  Var $OldReporter;

  Static Function Begin($Context):Self
  {
    $Assert=\WLib\UnitTest\C_Assert::Get();
    $OldContext=$Assert->GetContext();
    $OldReporter=$Context->Reporter;
    $Assert->SetContext($Context);
    If(!$Context->Reporter)
      $Context->Reporter=New \WLib\UnitTest\Report\C_Log($Context->Object_GetLoader()->GetLogger());
    Return New Self($Context, $Assert, $OldContext, $OldReporter);
  }

  Function __Construct($Context, $Assert, $OldContext, $OldReporter)
  {
    $this->Context    =$Context    ;
    $this->Assert     =$Assert     ;
    $this->OldContext =$OldContext ;
    $this->OldReporter=$OldReporter;
  }

  Function __Destruct()
  {
    $this->Assert->SetContext($this->OldContext);
    $this->Context->Reporter=$this->OldReporter;
  }
}
